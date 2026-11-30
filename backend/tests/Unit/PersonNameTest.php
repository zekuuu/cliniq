<?php

declare(strict_types=1);

use App\Shared\Support\PersonName;

// ADR-100: screens show the middle initial; printouts, profile headings and forms the full name.
it('shortens the middle name to its first letter, and keeps the full name intact', function () {
    expect(PersonName::short('Maria Angela', 'dela Cruz', 'Santos'))->toBe('Maria Angela D. Santos')
        ->and(PersonName::short('Ñora', 'ñuñez', 'Reyes'))->toBe('Ñora Ñ. Reyes')
        ->and(PersonName::short('Gian', null, 'Quizon'))->toBe('Gian Quizon')
        ->and(PersonName::short('Gian', '  ', 'Quizon'))->toBe('Gian Quizon')
        ->and(PersonName::format('Maria Angela', 'dela Cruz', 'Santos'))->toBe('Maria Angela dela Cruz Santos');
});
