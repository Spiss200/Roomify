<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voucher Pemesanan Roomify — {{ $booking->booking_code }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f9fafb;font-family:'Plus Jakarta Sans',Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f9fafb;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#ffffff;border:1px solid #e5e7eb;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#0f172a;padding:28px 32px;color:#ffffff;">
                            <div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#6ee7b7;font-weight:700;margin-bottom:6px;">
                                Roomify Medan &bull; E-Voucher Resmi
                            </div>
                            <h1 style="margin:0;font-size:24px;line-height:1.3;font-weight:700;color:#ffffff;">
                                Pemesanan Anda Terkonfirmasi
                            </h1>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px 32px;">
                            <div style="background-color:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;padding:18px 20px;text-align:center;margin-bottom:24px;">
                                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1.5px;color:#047857;font-weight:700;margin-bottom:4px;">
                                    Kode Pemesanan (Booking Code)
                                </div>
                                <div style="font-size:28px;font-weight:800;letter-spacing:2px;color:#0f172a;font-family:monospace;">
                                    {{ $booking->booking_code }}
                                </div>
                            </div>

                            <h2 style="margin:0 0 6px 0;font-size:18px;color:#0f172a;">
                                {{ $booking->hotel_name }}
                            </h2>
                            <p style="margin:0 0 20px 0;font-size:14px;color:#475569;">
                                Tipe Kamar: <strong>{{ $booking->room_type }}</strong> &bull; {{ $booking->guests }} Tamu &bull; {{ $booking->nights }} Malam
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-bottom:24px;font-size:14px;">
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#475569;">Nama Tamu</td>
                                    <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:600;color:#0f172a;">{{ $booking->guest_name }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#475569;">Check-in</td>
                                    <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:600;color:#0f172a;">
                                        {{ optional($booking->checkin_date)->format('d M Y') }} ({{ $booking->checkin_time ?? '14:00 WIB' }})
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#475569;">Check-out</td>
                                    <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:600;color:#0f172a;">
                                        {{ optional($booking->checkout_date)->format('d M Y') }} ({{ $booking->checkout_time ?? '12:00 WIB' }})
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#475569;">Subtotal Kamar</td>
                                    <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#0f172a;">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#475569;">Pajak &amp; Layanan (11%)</td>
                                    <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#0f172a;">Rp {{ number_format($tax, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 0;font-weight:700;font-size:16px;color:#0f172a;">Total Dibayar</td>
                                    <td align="right" style="padding:12px 0;font-weight:800;font-size:18px;color:#047857;">Rp {{ number_format($total, 0, ',', '.') }}</td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td align="center" style="padding:8px 0 16px 0;">
                                        <a href="{{ $lookupUrl }}"
                                           style="display:inline-block;background-color:#047857;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;padding:12px 28px;border-radius:9999px;">
                                            Cek pesanan
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;text-align:center;">
                                Tunjukkan voucher ini dan kartu identitas resmi (e-KTP) saat check-in di resepsionis hotel.<br>
                                Atau kunjungi <a href="{{ url('/booking/cari') }}" style="color:#047857;">{{ url('/booking/cari') }}</a> untuk mengelola pesanan Anda.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    @include('partials.roomify-polish')
</body>
</html>
