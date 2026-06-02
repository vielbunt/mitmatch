<?php
/**
 * mitmatch-mail.php
 *
 * Nimmt die kontaktanfragen vom mitmatch tool entgegen und schickt sie als mail raus.
 * Die datei muss im wordpress hauptordner liegen, also da wo auch wp-load.php liegt.
 *
 * Empfaenger adresse einfach hier unten anpassen:
 */
define( 'MITMATCH_RECIPIENT', 'info@vielbunt.org' );

// CORS kram, damit der browser die datei auch von woanders aus aufrufen darf
header( 'Access-Control-Allow-Origin: *' );
header( 'Access-Control-Allow-Methods: POST, OPTIONS' );
header( 'Access-Control-Allow-Headers: Content-Type' );

// den preflight vom browser einfach kurz abnicken
if ( $_SERVER['REQUEST_METHOD'] === 'OPTIONS' ) {
    http_response_code( 200 );
    exit;
}

header( 'Content-Type: application/json; charset=utf-8' );

if ( $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
    http_response_code( 405 );
    echo json_encode( [ 'success' => false, 'error' => 'Methode nicht erlaubt' ] );
    exit;
}

// wordpress laden, damit wir wp_mail() und die sanitize funktionen haben
require_once dirname( __FILE__ ) . '/wp-load.php';

// den json body auslesen den uns das frontend schickt
$raw  = file_get_contents( 'php://input' );
$data = json_decode( $raw, true );

if ( ! is_array( $data ) ) {
    http_response_code( 400 );
    echo json_encode( [ 'success' => false, 'error' => 'Ungültige Daten' ] );
    exit;
}

$name  = sanitize_text_field( $data['name']  ?? '' );
$email = sanitize_email( $data['email'] ?? '' );
$tasks = isset( $data['tasks'] ) && is_array( $data['tasks'] )
    ? array_map( 'sanitize_text_field', $data['tasks'] )
    : [];

// kurz checken ob die pflichtfelder auch wirklich da sind
if ( empty( $name ) ) {
    http_response_code( 400 );
    echo json_encode( [ 'success' => false, 'error' => 'Bitte gib deinen Namen ein.' ] );
    exit;
}
if ( ! is_email( $email ) ) {
    http_response_code( 400 );
    echo json_encode( [ 'success' => false, 'error' => 'Bitte gib eine gültige E-Mail-Adresse ein.' ] );
    exit;
}
if ( empty( $tasks ) ) {
    http_response_code( 400 );
    echo json_encode( [ 'success' => false, 'error' => 'Es wurden keine Aufgaben übermittelt.' ] );
    exit;
}

// jetzt die mail zusammenbauen
$task_list = implode( "\n  – ", $tasks );
$body  = "Neue Mitmatch-Anfrage:\n\n";
$body .= "Name:   {$name}\n";
$body .= "E-Mail: {$email}\n\n";
$body .= "Interessierte Aufgaben:\n  – {$task_list}\n\n";
$body .= "---\nGesendet über das Mitmatch-Tool auf vielbunt.org.";

$headers = [
    "Reply-To: {$name} <{$email}>",
    'Content-Type: text/plain; charset=UTF-8',
];

$sent = wp_mail( MITMATCH_RECIPIENT, "Mitmatch-Anfrage von {$name}", $body, $headers );

if ( $sent ) {
    echo json_encode( [ 'success' => true ] );
} else {
    http_response_code( 500 );
    echo json_encode( [
        'success' => false,
        'error'   => 'Die E-Mail konnte leider nicht gesendet werden. Bitte versuche es später erneut oder schreib uns direkt an info@vielbunt.org.',
    ] );
}
