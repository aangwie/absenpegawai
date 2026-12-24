<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardEnhancementTest extends TestCase
{
    use RefreshDatabase;

    private function pendingOvertime(User $employee, int $index, Carbon $createdAt): OvertimeRequest
    {
        $request = OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => Carbon::parse('2026-11-02')->addDays($index)->toDateString(),
            'reason' => 'Menyelesaikan pekerjaan produksi nomor '.$index,
            'status' => OvertimeRequest::STATUS_PENDING,
        ]);

        $request->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

        return $request;
    }

    public function test_sidebar_shows_pending_badges_for_overtime_and_leave(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

        for ($i = 1; $i <= 3; $i++) {
            $this->pendingOvertime($employee, $i, now()->subMinutes($i));
        }

        foreach ([1, 2] as $i) {
            LeaveRequest::create([
                'user_id' => $employee->id,
                'type' => LeaveRequest::TYPE_IZIN,
                'start_date' => '2026-11-0'.$i,
                'end_date' => '2026-11-0'.$i,
                'reason' => 'Keperluan keluarga '.$i,
                'status' => LeaveRequest::STATUS_PENDING,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('data-notif-badge="admin.lembur.index"', false)
            ->assertSee('data-notif-badge="admin.izin.index"', false)
            ->assertSee('aria-label="3 pengajuan menunggu"', false)
            ->assertSee('aria-label="2 pengajuan menunggu"', false);
    }

    public function test_sidebar_hides_badges_when_there_are_no_pending_requests(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('data-notif-badge=', false);
    }

    public function test_dashboard_shows_only_five_latest_pending_overtime_requests_with_datatable_modal(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

        $requests = collect();

        for ($i = 1; $i <= 7; $i++) {
            $requests->push($this->pendingOvertime($employee, $i, now()->subDays(8 - $i)));
        }

        $response = $this->actingAs($admin)->get(route('admin.dashboard'))

            ->assertOk()
            ->assertSee('data-pending-overtime-card', false)
            ->assertSee('Menampilkan 5 pengajuan terbaru dari 7 pengajuan menunggu.')
            ->assertSee('id="pendingOvertimeModal"', false)
            ->assertSee('data-datatable', false)
            ->assertSee('data-datatable-table', false)
            ->assertSee('data-datatable-search', false)
            ->assertSee('data-modal-open="pendingOvertimeModal"', false)
            ->assertSee('Pengajuan lembur menunggu');

        $pendingRequests = $response->viewData('pendingRequests');
        $allPendingRequests = $response->viewData('allPendingRequests');

        $this->assertCount(5, $pendingRequests);
        $this->assertCount(7, $allPendingRequests);
        $this->assertSame(
            $requests->sortByDesc('created_at')->take(5)->pluck('id')->values()->all(),
            $pendingRequests->pluck('id')->values()->all(),
        );

        // Kartu ringkasan hanya memuat 5 pengajuan terbaru.
        $this->assertSame(5, substr_count($response->getContent(), 'data-pending-request'));
    }

    public function test_dashboard_approves_overtime_with_approved_hours(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $request = $this->pendingOvertime($employee, 1, now());

        $this->actingAs($admin)
            ->post(route('admin.lembur.approve', $request), [
                'approved_hours' => 2,
                'admin_note' => 'Disetujui dari dashboard',
            ])
            ->assertRedirect();

        $request->refresh();

        $this->assertSame(OvertimeRequest::STATUS_APPROVED, $request->status);
        $this->assertSame(2.0, $request->approved_hours);
        $this->assertSame('Disetujui dari dashboard', $request->admin_note);
    }

    public function test_dashboard_quick_access_links_include_pending_counts(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $this->pendingOvertime($employee, 1, now());

        LeaveRequest::create([
            'user_id' => $employee->id,
            'type' => LeaveRequest::TYPE_SAKIT,
            'start_date' => '2026-11-05',
            'end_date' => '2026-11-05',
            'reason' => 'Demam',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Persetujuan ijin')
            ->assertSee(route('admin.izin.index'), false);
    }
}
