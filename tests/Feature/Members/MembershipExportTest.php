<?php

declare(strict_types=1);

use App\Models\Customer;
use App\Models\Member;
use App\Models\MembershipPeriod;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

it('exports active and expired membership records to Excel with literal text cells', function (): void {
    $memberViewer = User::factory()->create()->givePermissionTo(['member.view', 'report.export']);
    $customer = Customer::factory()->create(['name' => '=1+1', 'phone' => '081234567890']);
    $active = Member::factory()->for($customer)->create();
    MembershipPeriod::factory()->for($active)->create(['hours' => 20, 'amount' => 3250000]);
    $expired = Member::factory()->create(['start_date' => today()->subMonths(2), 'end_date' => today()->subMonth()]);

    $response = $this->actingAs($memberViewer)->get(route('members.export'))
        ->assertOk()->assertDownload('El Oasis - Membership '.today()->toDateString().'.xlsx');

    $file = $response->baseResponse;
    expect($file)->toBeInstanceOf(BinaryFileResponse::class);
    $path = $file->getFile()->getPathname();
    try {
        $book = IOFactory::load($path);
        $sheet = $book->getActiveSheet();
        expect($sheet->getCell('A1')->getValue())->toBe('Nama')
            ->and($sheet->getCell('A2')->getValue())->toBe('=1+1')
            ->and($sheet->getCell('A2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getCell('B2')->getValue())->toBe('081234567890')
            ->and($sheet->getCell('C2')->getValue())->toBe(20)->and($sheet->getCell('D2')->getValue())->toBe(3250000)
            ->and($sheet->getCell('A3')->getValue())->toBe($expired->customer->name);
        $book->disconnectWorksheets();
    } finally {
        unlink($path);
    }
});

it('requires both membership view and report export permissions', function (string $permission): void {
    $viewer = User::factory()->create()->givePermissionTo($permission);
    $this->actingAs($viewer)->get(route('members.export'))->assertForbidden();
})->with(['member.view', 'report.export']);
