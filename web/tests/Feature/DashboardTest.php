<?php

namespace Tests\Feature;

use App\Enums\OutreachStatus;
use App\Enums\SpecialUnlockRequestStatus;
use App\Models\Outreach;
use App\Models\OutreachSource;
use App\Models\OutreachType;
use App\Models\SpecialUnlockRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    private function total(string $status): \Closure
    {
        return fn ($statuses) => collect($statuses)->firstWhere('status', $status)['total'];
    }

    public function test_petugas_sees_only_their_own_outreach_with_revisions_first()
    {
        $this->travelTo('2026-10-30 03:00:00');
        $petugas = User::factory()->create();
        Outreach::factory()->for($petugas, 'petugas')->create(['nama' => 'Draft Saya', 'outreach_date' => '2026-10-02']);
        Outreach::factory()->for($petugas, 'petugas')->status(OutreachStatus::PerluPerbaikan)->create(['nama' => 'Revisi Saya', 'outreach_date' => '2026-10-20']);
        // An older Draft is outside the month's counts but still in the work queue (D-077).
        Outreach::factory()->for($petugas, 'petugas')->create(['nama' => 'Draft Lama', 'outreach_date' => '2026-08-10']);
        Outreach::factory()->count(3)->create(['outreach_date' => '2026-10-05']);

        $this->actingAs($petugas)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('role', 'PETUGAS')
                ->where('period', ['tahun' => 2026, 'bulan' => 10, 'years' => [2026]])
                ->has('statuses', 4)
                ->where('statuses', fn ($statuses) => collect($statuses)->sum('total') === 2)
                ->has('focus', 3)
                ->where('focus.0.nama', 'Revisi Saya')
                ->where('charts.total', 2)
                ->where('admin', null));
    }

    public function test_kepala_sees_every_status_but_drafts_and_the_queue()
    {
        $this->travelTo('2026-10-30 03:00:00');
        Outreach::factory()->count(2)->create(['outreach_date' => '2026-10-01']);
        Outreach::factory()->status(OutreachStatus::MenungguPengesahan)->create(['outreach_date' => '2026-10-01']);
        Outreach::factory()->status(OutreachStatus::PerluPerbaikan)->create(['outreach_date' => '2026-10-01']);
        Outreach::factory()->status(OutreachStatus::Selesai)->count(2)->create(['outreach_date' => '2026-10-01']);
        Outreach::factory()->status(OutreachStatus::Selesai)->create(['outreach_date' => '2026-09-01']);

        $this->actingAs(User::factory()->kepala()->create())->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('statuses', fn ($statuses) => collect($statuses)->pluck('status')->all() === ['MENUNGGU_PENGESAHAN', 'PERLU_PERBAIKAN', 'SELESAI'])
                ->where('statuses', fn ($statuses) => ($this->total('SELESAI'))($statuses) === 2)
                // Drafts are left out of the charts too (D-039).
                ->where('charts.total', 4)
                ->has('focus', 1)
                ->where('focus.0.status', 'MENUNGGU_PENGESAHAN'));
    }

    public function test_admin_sees_every_status_requests_and_archive_without_a_queue()
    {
        $this->travelTo('2026-10-30 03:00:00');
        Outreach::factory()->count(2)->create(['outreach_date' => '2026-10-01']);
        Outreach::factory()->status(OutreachStatus::MenungguPengesahan)->create(['outreach_date' => '2026-10-01']);
        $completed = Outreach::factory()->status(OutreachStatus::Selesai)->create(['outreach_date' => '2026-10-01']);
        $request = new SpecialUnlockRequest;
        $request->forceFill([
            'outreach_id' => $completed->id, 'requester_id' => $completed->petugas_id, 'requester_role_snapshot' => 'PETUGAS',
            'reason' => 'Koreksi.', 'status' => SpecialUnlockRequestStatus::Pending,
        ])->save();

        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('statuses', fn ($statuses) => ($this->total('DRAFT'))($statuses) === 2)
                ->has('focus', 0)
                ->where('filterOptions.statuses', [])
                ->where('admin.special_unlock_open', 1)
                // A factory SELESAI row has no approved version, so nothing to archive.
                ->where('admin.archive_pending', 0));
    }

    public function test_the_period_filter_drives_the_cards_and_charts()
    {
        $this->travelTo('2026-10-30 03:00:00');
        $rutilahu = OutreachType::factory()->create(['name' => 'Rutilahu']);
        $beasiswa = OutreachType::factory()->create(['name' => 'Beasiswa']);
        $baznas = OutreachSource::factory()->create(['name' => 'Baznas']);
        Outreach::factory()->count(2)->for($rutilahu, 'type')->for($baznas, 'source')->create(['outreach_date' => '2026-09-03']);
        Outreach::factory()->for($beasiswa, 'type')->for($baznas, 'source')->create(['outreach_date' => '2026-09-30']);
        Outreach::factory()->for($beasiswa, 'type')->for($baznas, 'source')->create(['outreach_date' => '2026-08-15']);
        Outreach::factory()->for($beasiswa, 'type')->for($baznas, 'source')->create(['outreach_date' => '2024-05-15']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('dashboard', ['tahun' => '2026', 'bulan' => '9']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('period', ['tahun' => 2026, 'bulan' => 9, 'years' => [2026, 2025, 2024]])
                ->where('statuses', fn ($statuses) => ($this->total('DRAFT'))($statuses) === 3)
                ->where('charts.month', '2026-09')
                ->where('charts.total', 3)
                ->has('charts.per_day', 30)
                ->where('charts.per_day.2.total', 2)
                ->where('charts.per_day.29.total', 1)
                ->where('charts.per_type.0', ['label' => 'Rutilahu', 'total' => 2])
                ->where('charts.per_type.1', ['label' => 'Beasiswa', 'total' => 1])
                ->where('charts.per_source', fn ($rows) => collect($rows)->firstWhere('label', 'Baznas')['total'] === 3)
                ->has('charts.trend', 12)
                ->where('charts.trend.11', fn ($month) => $month['month'] === '2026-09' && $month['created'] === 3)
                ->where('charts.trend.10.created', 1));

        // A malformed month or a future year falls back to the current one.
        foreach ([['bulan' => '13'], ['tahun' => '2099', 'bulan' => '9'], ['tahun' => 'x']] as $query) {
            $this->actingAs($admin)->get(route('dashboard', $query))
                ->assertInertia(fn (Assert $page) => $page
                    ->where('charts.month', isset($query['bulan']) && $query['bulan'] === '9' ? '2026-09' : '2026-10')
                    ->where('period.years', [2026, 2025, 2024]));
        }
    }

    public function test_a_petugas_counts_and_charts_only_their_own_outreach()
    {
        $this->travelTo('2026-10-30 03:00:00');
        $petugas = User::factory()->create();
        Outreach::factory()->for($petugas, 'petugas')->create(['outreach_date' => '2026-10-02']);
        Outreach::factory()->count(4)->create(['outreach_date' => '2026-10-02']);

        $this->actingAs($petugas)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('charts.total', 1)
                ->where('charts.trend.11.created', 1));
    }
}
