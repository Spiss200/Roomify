<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class AccountLiveController extends Controller
{
    private array $cols = [];

    private function cols(string $t): array
    {
        if (!isset($this->cols[$t])) {
            try { $this->cols[$t] = Schema::getColumnListing($t); }
            catch (\Throwable $e) { $this->cols[$t] = []; }
        }
        return $this->cols[$t];
    }

    private function pick(string $t, array $c): ?string
    {
        foreach ($c as $x) if (in_array($x, $this->cols($t), true)) return $x;
        return null;
    }

    private function isAdmin(object $row): bool
    {
        if (isset($row->is_admin)) return (bool) $row->is_admin;
        if (isset($row->role)) return in_array(strtolower((string) $row->role), ['admin','administrator','superadmin'], true);
        return false;
    }

    public function me(Request $r)
    {
        $u = $r->user();
        $row = DB::table('users')->where('id', $u->id)->first();
        $bUser  = $this->pick('bookings', ['user_id']);
        $bTotal = $this->pick('bookings', ['total', 'total_price', 'grand_total', 'amount']);
        $bStat  = $this->pick('bookings', ['payment_status', 'status']);

        $count = 0; $spend = 0; $paid = 0;
        if ($bUser) {
            $q = DB::table('bookings')->where($bUser, $u->id);
            $count = (clone $q)->count();
            if ($bStat) {
                $paidQ = (clone $q)->whereIn($bStat, ['paid','lunas','confirmed','paid_confirmed']);
                $paid = (clone $paidQ)->count();
                if ($bTotal) $spend = (float) (clone $paidQ)->sum($bTotal);
            }
        }

        $avatar = $row->avatar_path ?? null;
        return response()->json([
            'ok' => true,
            'id' => $u->id,
            'name' => $row->name ?? $u->name,
            'email' => $row->email ?? $u->email,
            'phone' => $row->phone ?? '',
            'city' => $row->city ?? '',
            'bio' => $row->bio ?? '',
            'avatar' => $avatar ? Storage::disk('public')->url($avatar) : null,
            'admin' => $this->isAdmin($row),
            'verified' => !empty($row->email_verified_at),
            'joined' => isset($row->created_at) ? substr((string) $row->created_at, 0, 10) : null,
            'bookings' => $count,
            'paid' => $paid,
            'spend' => $spend,
        ]);
    }

    public function bookings(Request $r)
    {
        $u = $r->user();
        $bUser = $this->pick('bookings', ['user_id']);
        if (!$bUser) return response()->json(['ok' => true, 'items' => []]);

        $code  = $this->pick('bookings', ['booking_code','code','kode_booking']);
        $hotel = $this->pick('bookings', ['hotel_name','hotel','hotel_id']);
        $total = $this->pick('bookings', ['total','total_price','grand_total','amount']);
        $stat  = $this->pick('bookings', ['payment_status','status']);
        $date  = $this->pick('bookings', ['checkin_date','check_in','checkin','created_at']);
        $method= $this->pick('bookings', ['payment_method','method','metode']);

        $rows = DB::table('bookings')->where($bUser, $u->id)->orderByDesc('id')->limit(60)->get();
        $items = $rows->map(function ($b) use ($code,$hotel,$total,$stat,$date,$method) {
            $s = strtolower((string) ($stat ? ($b->{$stat} ?? '') : ''));
            $norm = in_array($s, ['paid','lunas','confirmed','paid_confirmed'], true) ? 'paid'
                : (in_array($s, ['cancelled','canceled','batal','dibatalkan','refunded'], true) ? 'cancelled' : 'pending');
            return [
                'id' => $b->id,
                'code' => $code ? (string) ($b->{$code} ?? '') : ('#'.$b->id),
                'hotel' => $hotel ? (string) ($b->{$hotel} ?? '') : 'Hotel',
                'total' => $total ? (float) ($b->{$total} ?? 0) : 0,
                'status' => $norm,
                'raw' => $s,
                'date' => $date ? substr((string) ($b->{$date} ?? ''), 0, 10) : null,
                'method' => $method ? strtoupper((string) ($b->{$method} ?? '')) : null,
            ];
        });
        return response()->json(['ok' => true, 'items' => $items]);
    }

    public function updateProfile(Request $r)
    {
        $u = $r->user();
        $data = $r->validate([
            'name'  => ['required','string','min:3','max:120'],
            'email' => ['required','email','max:190','unique:users,email,'.$u->id],
            'phone' => ['nullable','string','max:32'],
            'city'  => ['nullable','string','max:80'],
            'bio'   => ['nullable','string','max:300'],
        ]);
        $payload = [];
        foreach (['name','email','phone','city','bio'] as $k) {
            if (in_array($k, $this->cols('users'), true)) $payload[$k] = $data[$k] ?? null;
        }
        if (isset($payload['name'])) $payload['name'] = trim($payload['name']);
        DB::table('users')->where('id', $u->id)->update($payload);
        return $this->me($r);
    }

    public function uploadAvatar(Request $r)
    {
        $r->validate(['avatar' => ['required','image','mimes:jpg,jpeg,png,webp,gif','max:4096']]);
        $u = $r->user();
        $row = DB::table('users')->where('id', $u->id)->first();
        $file = $r->file('avatar');
        $path = $file->storeAs('avatars', $u->id.'_'.time().'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg'), 'public');
        if (!empty($row->avatar_path) && $row->avatar_path !== $path) Storage::disk('public')->delete($row->avatar_path);
        DB::table('users')->where('id', $u->id)->update(['avatar_path' => $path]);
        return $this->me($r);
    }

    public function removeAvatar(Request $r)
    {
        $u = $r->user();
        $row = DB::table('users')->where('id', $u->id)->first();
        if (!empty($row->avatar_path)) Storage::disk('public')->delete($row->avatar_path);
        DB::table('users')->where('id', $u->id)->update(['avatar_path' => null]);
        return $this->me($r);
    }

    public function resetHistory(Request $r)
    {
        $r->validate(['confirm' => ['required','in:RESET']]);
        $u = $r->user();
        $bUser = $this->pick('bookings', ['user_id']);
        if (!$bUser) return response()->json(['ok' => false, 'message' => 'Kolom user_id tidak ditemukan.'], 422);

        $ids = DB::table('bookings')->where($bUser, $u->id)->pluck('id')->all();
        DB::table('bookings')->where($bUser, $u->id)->update([$bUser => null]);
        return response()->json(['ok' => true, 'detached' => count($ids), 'ids' => $ids]);
    }

    public function restoreHistory(Request $r)
    {
        $data = $r->validate(['ids' => ['required','array'], 'ids.*' => ['integer']]);
        $u = $r->user();
        $bUser = $this->pick('bookings', ['user_id']);
        if (!$bUser) return response()->json(['ok' => false], 422);
        $n = DB::table('bookings')->whereIn('id', $data['ids'])->whereNull($bUser)->update([$bUser => $u->id]);
        return response()->json(['ok' => true, 'restored' => $n]);
    }
}
