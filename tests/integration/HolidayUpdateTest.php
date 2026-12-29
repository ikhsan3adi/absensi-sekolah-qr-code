<?php

namespace Tests\Integration;

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class HolidayUpdateTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = null;
    protected $seed        = ['\App\Database\Seeds\GeneralSettingsSeeder'];
    protected $seedOnce    = true;

    /**
     * @var array<string, mixed>
     */
    private array $filtersBackup = [];

    private int $holidayId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->filtersBackup = config('Filters')->globals;
        unset(config('Filters')->globals['before']['csrf']);

        $this->db->table('tb_hari_libur')->truncate();
        $this->holidayId = $this->createHoliday('2030-01-01', 'Tahun Baru');
    }

    protected function tearDown(): void
    {
        config('Filters')->globals = $this->filtersBackup;

        parent::tearDown();
    }

    public function testSuperadminCanChangeDateAndDescription(): void
    {
        $this->actingAs($this->makeUser('superadmin'));

        $result = $this->update(['tanggal' => '2030-02-03', 'keterangan' => 'Libur Semester']);

        $result->assertRedirect();
        $this->assertStringEndsWith('admin/holiday?month=02&year=2030', $result->getRedirectUrl());
        $this->seeInDatabase('tb_hari_libur', [
            'id'         => $this->holidayId,
            'tanggal'    => '2030-02-03',
            'keterangan' => 'Libur Semester',
        ]);
    }

    public function testCanChangeDescriptionWithoutChangingDate(): void
    {
        $this->actingAs($this->makeUser('superadmin'));

        $this->update(['keterangan' => 'Tahun Baru Masehi']);

        $this->seeInDatabase('tb_hari_libur', ['id' => $this->holidayId, 'keterangan' => 'Tahun Baru Masehi']);
    }

    /**
     * @dataProvider provideInvalidInput
     */
    public function testRejectsInvalidInput(array $input): void
    {
        $this->createHoliday('2030-01-02', 'Cuti Bersama');
        $this->actingAs($this->makeUser('superadmin'));

        $this->update($input)->assertSessionHas('error');

        $this->assertUnchanged();
    }

    public static function provideInvalidInput(): iterable
    {
        return [
            'tanggal milik hari libur lain' => [['tanggal' => '2030-01-02']],
            'tanggal tidak valid'           => [['tanggal' => '2030-02-31']],
            'tanggal kosong'                => [['tanggal' => '']],
            'keterangan kosong'             => [['keterangan' => '']],
            'keterangan terlalu panjang'    => [['keterangan' => str_repeat('a', 256)]],
        ];
    }

    public function testUnknownHolidayIsReported(): void
    {
        $this->actingAs($this->makeUser('superadmin'));

        $this->update(['id' => 999999])->assertSessionHas('error', 'Hari libur tidak ditemukan.');
    }

    public function testUserWithoutPermissionCannotUpdate(): void
    {
        $this->actingAs($this->makeUser('scanner'));

        $this->update(['keterangan' => 'Diubah'])->assertRedirect();

        $this->assertUnchanged();
    }

    public function testEditButtonEscapesDescription(): void
    {
        $this->createHoliday('2030-01-05', '"><script>alert(1)</script>');
        $this->actingAs($this->makeUser('superadmin'));

        $result = $this->get('admin/holiday?month=01&year=2030');

        $result->assertStatus(200);
        $result->assertSee('btn-edit');
        $this->assertStringNotContainsString('<script>alert(1)</script>', $result->getBody());
    }

    public function testEveryActionReturnsToTheAffectedMonth(): void
    {
        $this->actingAs($this->makeUser('superadmin'));
        $lain = $this->createHoliday('2030-01-07', 'Libur Lain');

        $results = [
            $this->post('admin/holiday/save', [
                'tanggal_mulai'   => '2030-01-08',
                'tanggal_selesai' => '2030-01-09',
                'keterangan'      => 'Libur Baru',
            ]),
            $this->get('admin/holiday/generate-weekend?month=1&year=2030'),
            $this->delete('admin/holiday/delete/' . $lain),
            $this->post('admin/holiday/bulk-delete', ['holiday_ids' => [$this->holidayId]]),
        ];

        foreach ($results as $result) {
            $this->assertStringEndsWith('admin/holiday?month=01&year=2030', $result->getRedirectUrl());
        }
    }

    public function testGenerateWeekendUsesSelectedMonth(): void
    {
        $this->actingAs($this->makeUser('superadmin'));

        $this->get('admin/holiday/generate-weekend?month=1&year=2030');

        $this->seeInDatabase('tb_hari_libur', ['tanggal' => '2030-01-06']);
    }

    public function testInvalidMonthAndYearFallBackToToday(): void
    {
        $this->actingAs($this->makeUser('superadmin'));

        $result = $this->get('admin/holiday?month=13&year=' . urlencode('<b id="uji">'));

        $result->assertStatus(200);
        $this->assertStringNotContainsString('<b id="uji">', $result->getBody());
        $this->assertStringContainsString(date('F') . ' ' . date('Y'), $result->getBody());
    }

    private function update(array $input)
    {
        return $this->post('admin/holiday/update', $input + [
            'id'         => $this->holidayId,
            'tanggal'    => '2030-01-01',
            'keterangan' => 'Tahun Baru',
        ]);
    }

    private function assertUnchanged(): void
    {
        $this->seeInDatabase('tb_hari_libur', [
            'id'         => $this->holidayId,
            'tanggal'    => '2030-01-01',
            'keterangan' => 'Tahun Baru',
        ]);
    }

    private function createHoliday(string $tanggal, string $keterangan): int
    {
        $this->db->table('tb_hari_libur')->insert(['tanggal' => $tanggal, 'keterangan' => $keterangan]);

        return (int) $this->db->insertID();
    }

    private function makeUser(string $group): User
    {
        $provider = auth()->getProvider();
        $name     = $group . '_' . bin2hex(random_bytes(4));

        $user = new User(['username' => $name, 'email' => $name . '@example.com', 'password' => 'Password123!']);
        $user->active = 1;
        $provider->save($user);

        $created = $provider->findById($provider->getInsertID());
        $created->addGroup($group);

        return $created;
    }
}
