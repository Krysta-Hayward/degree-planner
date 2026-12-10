<?php

use App\Support\Quarter;

test('quarters sort in calendar order', function () {
    $quarters = ['Fall 2027', 'Winter 2027', 'Summer 2027', 'Fall 2026', 'Spring 2027', 'Winter 2028'];

    usort($quarters, fn ($a, $b) => Quarter::order($a) <=> Quarter::order($b));

    expect($quarters)->toBe(['Fall 2026', 'Winter 2027', 'Spring 2027', 'Summer 2027', 'Fall 2027', 'Winter 2028']);
});

test('a quarter with or without a space gives the same number', function () {
    expect(Quarter::order('winter2027'))->toBe(Quarter::order('Winter 2027'));
});

test('something that is not a quarter sorts first', function () {
    expect(Quarter::order('not a quarter'))->toBe(0);
});
