<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use SynchoraHealth\Immunization\Registry;
use SynchoraHealth\Immunization\Example\StaffAccess;

app()->bind(Registry::class, fn () => new Registry(DB::connection(), config('registry.schedule')));

Route::middleware(StaffAccess::class)->group(function () {
    Route::pattern('child', '[1-9][0-9]{0,17}');
    Route::pattern('dose', '[1-9][0-9]{0,17}');

    Route::post('/children', function (Request $request, Registry $registry) {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $id = $registry->register($request->attributes->get('clinic'), $input['name'], $input['birth_date']);

        return response()->json(['id' => $id], 201);
    });

    Route::post('/children/{child}/doses', function (Request $request, Registry $registry, int $child) {
        $input = $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'given_on' => ['required', 'date_format:Y-m-d'],
        ]);
        $id = $registry->record(
            $request->attributes->get('clinic'),
            $child,
            $input['code'],
            $input['given_on'],
            $request->attributes->get('actor')
        );
        abort_if($id === null, 404);

        return response()->json(['id' => $id, 'revision' => 1], 201);
    });

    Route::patch('/children/{child}/doses/{dose}', function (Request $request, Registry $registry, int $child, int $dose) {
        $input = $request->validate([
            'revision' => ['required', 'integer', 'min:1', 'max:2147483646'],
            'given_on' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $revision = $registry->correct(
            $request->attributes->get('clinic'),
            $child,
            $dose,
            (int) $input['revision'],
            $input['given_on'],
            $input['reason'],
            $request->attributes->get('actor')
        );
        abort_if($revision === null, 404);

        return response()->json(['id' => $dose, 'revision' => $revision]);
    });

    Route::get('/children/{child}/next-due', function (Request $request, Registry $registry, int $child) {
        $result = $registry->nextDue($request->attributes->get('clinic'), $child);
        abort_if($result === null, 404);

        return response()->json($result);
    });
});
