<?php

use App\Models\Factory;
use App\Services\ReportNumberGenerator;

test('report number generator creates correctly formatted sequence numbers', function () {
    $factory = Factory::create([
        'code' => '1',
        'name' => 'PT PRIMA SEJATI SEJAHTERA 1',
        'report_prefix' => 'P1',
    ]);

    $generator = new ReportNumberGenerator;

    $no1 = $generator->generate($factory, 26);
    expect($no1)->toBe('P1-QCC-26-00001');

    $no2 = $generator->generate($factory, 26);
    expect($no2)->toBe('P1-QCC-26-00002');

    $no3 = $generator->generate($factory, 26);
    expect($no3)->toBe('P1-QCC-26-00003');
});

test('report number generator resets sequence when a new year starts', function () {
    $factory = Factory::create([
        'code' => '8',
        'name' => 'PT PAN BROTHERS TBK (8)',
        'report_prefix' => 'P8',
    ]);

    $generator = new ReportNumberGenerator;

    $no26 = $generator->generate($factory, 26);
    expect($no26)->toBe('P8-QCC-26-00001');

    $no27 = $generator->generate($factory, 27);
    expect($no27)->toBe('P8-QCC-27-00001');
});
