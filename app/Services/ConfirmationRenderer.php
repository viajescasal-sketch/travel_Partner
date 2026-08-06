<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Airline;
use App\Models\Hotel;
use App\Models\Settings;

/**
 * Construye el HTML de la confirmacion de servicios a partir de una
 * reserva. Este mismo HTML se usa para:
 *   - la vista previa dentro del CRM (public/reservations/preview.php)
 *   - la exportacion a PDF (Dompdf, via PdfGenerator)
 */
final class ConfirmationRenderer
{
    public static function html(array $reservation): string
    {
        $settings = Settings::all();

        $hotel = !empty($reservation['hotel_id']) ? Hotel::find((int) $reservation['hotel_id']) : null;
        $airline = !empty($reservation['airline_id']) ? Airline::find((int) $reservation['airline_id']) : null;

        $hotelName = $reservation['hotel_name_override'] ?: ($hotel['name'] ?? '');
        $hotelStars = (int) ($reservation['hotel_stars_override'] ?: ($hotel['stars'] ?? 5));
        $hotelPhone = $hotel['phone'] ?? '';
        $hotelAddress = $hotel['address'] ?? '';

        $airlineName = $reservation['airline_name'] ?: ($airline['name'] ?? '');
        $airlinePhone = $airline['phone'] ?? '';

        $nights = nights_between($reservation['check_in_date'] ?? null, $reservation['check_out_date'] ?? null)
            ?? nights_between($reservation['start_date'] ?? null, $reservation['end_date'] ?? null);
        $days = $nights !== null ? $nights + 1 : null;

        ob_start();
        include __DIR__ . '/../Templates/confirmation.php';
        return (string) ob_get_clean();
    }
}
