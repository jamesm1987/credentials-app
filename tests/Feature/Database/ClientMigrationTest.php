<?php

use Illuminate\Support\Facades\Schema;

test('clients table has expected columns', function () {
    expect(Schema::hasTable('clients'))->toBeTrue();
    expect(Schema::hasColumns('clients', [
        'id',
        'name',
        'created_at',
        'updated_at',
        'deleted_at',
    ]))->toBeTrue();
});
