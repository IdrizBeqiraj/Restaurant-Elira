<?php
// Aktivizo error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

// Përfshij PHPMailer dhe database
require '../PHPMailer-master/src/PHPMailer.php';
require '../PHPMailer-master/src/SMTP.php';
require '../PHPMailer-master/src/Exception.php';
require 'database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Funksioni për gjenerimin e token-it
function generateConfirmationToken($data) {
    return md5($data['email'] . $data['date'] . $data['time'] . time() . uniqid());
}

// Funksioni për përkthimin e vlerave
function translateValue($value, $type) {
    if (empty($value)) {
        return 'Nuk është specifikuar';
    }
    
    $translations = [
        'occasion' => [
            'birthday' => 'Ditëlindje',
            'anniversary' => 'Përvjetor',
            'business' => 'Takim Biznesi',
            'date' => 'Takim Romantik',
            'family' => 'Takim Familjar',
            'other' => 'Tjetër'
        ],
        'preferences' => [
            'window' => 'Tavolinë pranë dritares',
            'quiet' => 'Zonë e qetë',
            'garden' => 'Zonë e jashtme',
            'private' => 'Zonë private'
        ],
        'payment' => [
            'cash' => 'Cash në Restorant',
            'bank' => 'Pagesë Bankare'
        ]
    ];
    
    return $translations[$type][$value] ?? $value;
}

// Nëse është kërkesë GET për konfirmim
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    $token = $_GET['token'] ?? '';
    
    if (empty($token)) {
        showErrorPage("Token i pavlefshëm!");
        exit;
    }
    
    // Merr rezervimin nga database
    $reservation = getReservation($token);
    if (!$reservation) {
        showErrorPage("Rezervimi nuk u gjet!");
        exit;
    }
    
    $data = $reservation['data'];
    $name = $data['name'];
    $email = $data['email'];
    $phone = $data['phone'];
    $guests = $data['guests'];
    $date = $data['date'];
    $time = $data['time'];
    $occasion = translateValue($data['occasion'] ?? '', 'occasion');
    $preferences = translateValue($data['preferences'] ?? '', 'preferences');
    $message = $data['message'] ?? 'Nuk ka mesazh shtesë';
    $menuSummary = $data['menuSummary'] ?? '';
    $menuTotal = $data['menuTotal'] ?? '0';
    $paymentMethod = translateValue($data['paymentMethod'] ?? '', 'payment');
    
    $date_formatted = date('d/m/Y', strtotime($date));
    
    if ($action === 'confirm') {
        // Përditëso statusin në database
        updateReservationStatus($token, 'confirmed');
        
        // Dërgo email konfirmimi tek klienti
        sendConfirmationEmail($name, $email, $phone, $date_formatted, $time, $guests, $occasion, $preferences, $message, $menuSummary, $menuTotal, $paymentMethod, true);
        
        // Shfaq faqen e suksesit
        showConfirmationPage(true, $name, $date_formatted, $time);
        
    } elseif ($action === 'reject') {
        // Përditëso statusin në database
        updateReservationStatus($token, 'rejected');
        
        // Dërgo email refuzimi tek klienti
        sendConfirmationEmail($name, $email, $phone, $date_formatted, $time, $guests, $occasion, $preferences, $message, $menuSummary, $menuTotal, $paymentMethod, false);
        
        // Shfaq faqen e refuzimit
        showConfirmationPage(false, $name, $date_formatted, $time);
    }
    
    exit;
}

// Kodi i mëparshëm për rezervime të reja POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['success' => false, 'errors' => ['Të dhënat nuk janë në format të saktë JSON.']]);
        exit;
    }
    
    if (!$data) {
        http_response_code(400);
        echo json_encode(['success' => false, 'errors' => ['Të dhënat nuk u pranuan.']]);
        exit;
    }
    
    // Validimi
    $name = isset($data['name']) ? trim($data['name']) : '';
    $email = isset($data['email']) ? trim($data['email']) : '';
    $phone = isset($data['phone']) ? trim($data['phone']) : '';
    $guests = isset($data['guests']) ? trim($data['guests']) : '';
    $date = isset($data['date']) ? trim($data['date']) : '';
    $time = isset($data['time']) ? trim($data['time']) : '';
    $occasion = isset($data['occasion']) ? trim($data['occasion']) : '';
    $preferences = isset($data['preferences']) ? trim($data['preferences']) : '';
    $message = isset($data['message']) ? trim($data['message']) : '';
    $menuSummary = isset($data['menuSummary']) ? trim($data['menuSummary']) : '';
    $menuTotal = isset($data['menuTotal']) ? trim($data['menuTotal']) : '';
    $paymentMethod = isset($data['paymentMethod']) ? trim($data['paymentMethod']) : '';
    
    // Merr të dhënat e pagesës bankare nëse ekzistojnë
    $bankName = isset($data['bank_bankName']) ? trim($data['bank_bankName']) : '';
    $accountNumber = isset($data['bank_accountNumber']) ? trim($data['bank_accountNumber']) : '';
    $accountHolder = isset($data['bank_accountHolder']) ? trim($data['bank_accountHolder']) : '';
    $paymentReference = isset($data['bank_paymentReference']) ? trim($data['bank_paymentReference']) : '';
    $bankMessage = isset($data['bank_bankMessage']) ? trim($data['bank_bankMessage']) : '';
    
    $errors = [];
    if (empty($name)) $errors[] = "Emri është i detyrueshëm";
    if (empty($email)) $errors[] = "Email-i është i detyrueshëm";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email-i nuk është valid";
    if (empty($phone)) $errors[] = "Telefoni është i detyrueshëm";
    if (empty($guests)) $errors[] = "Numri i personave është i detyrueshëm";
    if (empty($date)) $errors[] = "Data është e detyrueshme";
    if (empty($time)) $errors[] = "Koha është e detyrueshme";
    
    // Validimi i kohës (11:00 - 23:00)
    if (!empty($time)) {
        $time_parts = explode(':', $time);
        $hour = (int)$time_parts[0];
        
        if ($hour < 11 || $hour > 23) {
            $errors[] = "Rezervimet mund të bëhen vetëm nga ora 11:00 deri në 23:00";
        }
    }
    
    // Validimi i datës (maksimum 1 muaj në para)
    if (!empty($date)) {
        $current_date = date('Y-m-d');
        $max_date = date('Y-m-d', strtotime('+1 month'));
        
        if ($date < $current_date) {
            $errors[] = "Data e rezervimit nuk mund të jetë në të kaluarën";
        } elseif ($date > $max_date) {
            $errors[] = "Rezervimet mund të bëhen vetëm për 1 muaj në para";
        }
    }
    
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }
    
    try {
        // Gjenero token dhe ruaj në database
        $token = generateConfirmationToken($data);
        
        // Krijo array të të dhënave të plota për database
        $reservationData = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'guests' => $guests,
            'date' => $date,
            'time' => $time,
            'occasion' => $occasion,
            'preferences' => $preferences,
            'message' => $message,
            'menuSummary' => $menuSummary,
            'menuTotal' => $menuTotal,
            'paymentMethod' => $paymentMethod,
            'bankName' => $bankName,
            'accountNumber' => $accountNumber,
            'accountHolder' => $accountHolder,
            'paymentReference' => $paymentReference,
            'bankMessage' => $bankMessage
        ];
        
        saveReservation($reservationData, $token);
        
        // Dërgo email tek restoranti me butona
        sendReservationEmailToRestaurant($reservationData, $token);
        
        // Dërgo email konfirmimi tek klienti
        sendInitialConfirmationToClient($reservationData);
        
        echo json_encode([
            'success' => true,
            'message' => 'Rezervimi u dërgua me sukses! Do t\'ju kontaktojmë brenda 24 orëve për konfirmim.',
            'token' => $token
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'errors' => ["Gabim në dërgimin e email-it. Ju lutemi provoni përsëri."]
        ]);
    }
    
    exit;
}

// Funksionet ndihmëse
function sendReservationEmailToRestaurant($data, $token) {
    $mail = new PHPMailer(true);
    
    // Konfigurimi bazë i SMTP
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'idriz.beqiraj@gmail.com';
    $mail->Password   = 'ccib qopi nosz cnvq';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    
    // Konfigurimi për HTML email
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';
    $mail->ContentType = 'text/html; charset=UTF-8';
    
    $name = $data['name'];
    $email = $data['email'];
    $phone = $data['phone'];
    $guests = $data['guests'];
    $date = $data['date'];
    $time = $data['time'];
    $occasion = translateValue($data['occasion'] ?? '', 'occasion');
    $preferences = translateValue($data['preferences'] ?? '', 'preferences');
    $message = $data['message'] ?? 'Nuk ka mesazh shtesë';
    $menuSummary = $data['menuSummary'] ?? '';
    $menuTotal = $data['menuTotal'] ?? '0';
    $paymentMethod = translateValue($data['paymentMethod'] ?? '', 'payment');
    
    $date_formatted = date('d/m/Y', strtotime($date));
    
    // Gjenero URL-t e konfirmimit
    $base_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
    $confirm_url = $base_url . "/reservation.php?action=confirm&token=" . $token;
    $reject_url = $base_url . "/reservation.php?action=reject&token=" . $token;
    
    $mail->setFrom('noreply@restorantelira.com', 'Restorant Elira');
    $mail->addAddress('idriz.beqiraj@gmail.com', 'Restorant Elira');
    $mail->addReplyTo($email, $name);
    
    $mail->Subject = '📅 REZERVIM I RI - Kërkon Konfirmim - Restorant Elira';
    
    $email_body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
            body { font-family: 'Inter', Arial, sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; margin: 0; padding: 20px; }
            .container { max-width: 800px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
            .header { background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 40px 30px; text-align: center; }
            .header h1 { margin: 0; font-size: 28px; font-weight: 700; }
            .content { padding: 40px 30px; }
            .detail-section { background: #f8f9fa; border-radius: 10px; padding: 25px; margin-bottom: 25px; border-left: 4px solid #3498db; }
            .detail-row { display: flex; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e9ecef; }
            .detail-row:last-child { border-bottom: none; }
            .detail-label { font-weight: 600; color: #3498db; width: 200px; flex-shrink: 0; font-size: 14px; }
            .detail-value { flex: 1; font-weight: 500; color: #495057; }
            .action-buttons { text-align: center; margin: 30px 0; }
            .btn { display: inline-block; padding: 15px 30px; margin: 0 10px; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 16px; transition: all 0.3s ease; }
            .btn-confirm { background: #27ae60; color: white; }
            .btn-reject { background: #e74c3c; color: white; }
            .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
            .footer { background: #2c3e50; padding: 30px; text-align: center; color: #ecf0f1; font-size: 14px; }
            .message-box { background: #fff3cd; padding: 20px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #ffc107; }
            .menu-section { background: #e8f5e8; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #27ae60; }
            .bank-section { background: #e8f4fd; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3498db; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>📅 REZERVIM I RI - KËRKON KONFIRMIM</h1>
                <p>Restorant Elira - Suharekë</p>
            </div>
            <div class='content'>
                <div class='detail-section'>
                    <h3 style='color: #3498db; margin-top: 0; margin-bottom: 20px;'>👤 Informacionet e Klientit</h3>
                    <div class='detail-row'>
                        <div class='detail-label'>👤 Emri:</div>
                        <div class='detail-value'><strong>$name</strong></div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>📧 Email:</div>
                        <div class='detail-value'>$email</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>📞 Telefoni:</div>
                        <div class='detail-value'>$phone</div>
                    </div>
                </div>
                
                <div class='detail-section'>
                    <h3 style='color: #3498db; margin-top: 0; margin-bottom: 20px;'>📅 Detajet e Rezervimit</h3>
                    <div class='detail-row'>
                        <div class='detail-label'>👥 Persona:</div>
                        <div class='detail-value'>$guests persona</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>📅 Data:</div>
                        <div class='detail-value'>$date_formatted</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>⏰ Koha:</div>
                        <div class='detail-value'>$time</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>🎉 Rasti:</div>
                        <div class='detail-value'>$occasion</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>⭐ Preferenca të veçanta:</div>
                        <div class='detail-value'>$preferences</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>💳 Mënyra e Pagesës:</div>
                        <div class='detail-value'><strong>$paymentMethod</strong></div>
                    </div>
                </div>";

    // Shto seksionin e menusë nëse ka produkte
    if (!empty($menuSummary)) {
        $email_body .= "
                <div class='menu-section'>
                    <h3 style='color: #27ae60; margin-top: 0; margin-bottom: 15px;'>🍽️ Porositë nga Menyja</h3>
                    <div class='detail-row'>
                        <div class='detail-label'>📋 Përmbledhja:</div>
                        <div class='detail-value'>$menuSummary</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>💰 Totali:</div>
                        <div class='detail-value'><strong>€$menuTotal</strong></div>
                    </div>
                </div>";
    }

    // Shto seksionin e pagesës bankare nëse është e zgjedhur
    if ($data['paymentMethod'] === 'bank' && !empty($data['bankName'])) {
        $email_body .= "
                <div class='bank-section'>
                    <h3 style='color: #3498db; margin-top: 0; margin-bottom: 15px;'>🏦 Detajet e Pagesës Bankare</h3>
                    <div class='detail-row'>
                        <div class='detail-label'>🏦 Banka:</div>
                        <div class='detail-value'>{$data['bankName']}</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>📊 Numri i Llogarisë:</div>
                        <div class='detail-value'>{$data['accountNumber']}</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>👤 Emri i Mbajtësit:</div>
                        <div class='detail-value'>{$data['accountHolder']}</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>🏷️ Referenca:</div>
                        <div class='detail-value'>{$data['paymentReference']}</div>
                    </div>";
        
        if (!empty($data['bankMessage'])) {
            $email_body .= "
                    <div class='detail-row'>
                        <div class='detail-label'>💬 Mesazh:</div>
                        <div class='detail-value'>{$data['bankMessage']}</div>
                    </div>";
        }
        
        $email_body .= "
                </div>";
    }

    if (!empty($message) && $message !== 'Nuk ka mesazh shtesë') {
        $email_body .= "
                <div class='message-box'>
                    <div style='font-weight: 600; color: #856404; margin-bottom: 10px;'>💬 Mesazh shtesë:</div>
                    <div style='white-space: pre-line;'>$message</div>
                </div>";
    }
    
    $email_body .= "
                <div class='action-buttons'>
                    <h3 style='color: #2c3e50; margin-bottom: 20px;'>Konfirmo ose Refuzo këtë rezervim:</h3>
                    <a href='$confirm_url' class='btn btn-confirm'>✅ PRANO REZERVIMIN</a>
                    <a href='$reject_url' class='btn btn-reject'>❌ REFUZO REZERVIMIN</a>
                </div>
                
                <div style='background: #e8f4fd; padding: 15px; border-radius: 8px; text-align: center;'>
                    <p style='margin: 0; color: #3498db; font-weight: 500;'>
                        ⏰ Ju keni 24 orë për t'iu përgjigjur këtij rezervimi
                    </p>
                </div>
            </div>
            <div class='footer'>
                <p><strong>Restorant Elira</strong> - Shije Autentike e Kuzhinës Tradicionale</p>
                <p>📞 +383 49 123 456 | 📍 Rruga e Dëshmorëve, Suharekë</p>
            </div>
        </div>
    </body>
    </html>";
    
    // Versioni tekstual për email client-et që nuk mbështesin HTML
    $text_body = "REZERVIM I RI - Kërkon Konfirmim\n\n";
    $text_body .= "INFORMACIONET E KLIENTIT:\n";
    $text_body .= "Emri: $name\n";
    $text_body .= "Email: $email\n";
    $text_body .= "Telefon: $phone\n\n";
    $text_body .= "DETAJET E REZERVIMIT:\n";
    $text_body .= "Persona: $guests\n";
    $text_body .= "Data: $date_formatted\n";
    $text_body .= "Koha: $time\n";
    $text_body .= "Rasti: $occasion\n";
    $text_body .= "Preferenca të veçanta: $preferences\n";
    $text_body .= "Pagesa: $paymentMethod\n";
    
    if (!empty($menuSummary)) {
        $text_body .= "\nPOROSITË NGA MENYJA:\n";
        $text_body .= "Përmbledhja: $menuSummary\n";
        $text_body .= "Totali: €$menuTotal\n";
    }
    
    if ($data['paymentMethod'] === 'bank' && !empty($data['bankName'])) {
        $text_body .= "\nDETAJET E PAGESËS BANKARE:\n";
        $text_body .= "Banka: {$data['bankName']}\n";
        $text_body .= "Numri i Llogarisë: {$data['accountNumber']}\n";
        $text_body .= "Emri i Mbajtësit: {$data['accountHolder']}\n";
        $text_body .= "Referenca: {$data['paymentReference']}\n";
        if (!empty($data['bankMessage'])) {
            $text_body .= "Mesazh: {$data['bankMessage']}\n";
        }
    }
    
    if (!empty($message) && $message !== 'Nuk ka mesazh shtesë') {
        $text_body .= "\nMESAZH SHTESË:\n$message\n";
    }
    
    $text_body .= "\nVEPRIMI:\n";
    $text_body .= "Konfirmo: $confirm_url\n";
    $text_body .= "Refuzo: $reject_url\n";
    
    $mail->Body = $email_body;
    $mail->AltBody = $text_body;
    
    $mail->send();
}

function sendInitialConfirmationToClient($data) {
    $mail = new PHPMailer(true);
    
    // Konfigurimi bazë i SMTP
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'idriz.beqiraj@gmail.com';
    $mail->Password   = 'ccib qopi nosz cnvq';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    
    // Konfigurimi për HTML email
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';
    $mail->ContentType = 'text/html; charset=UTF-8';
    
    $name = $data['name'];
    $email = $data['email'];
    $phone = $data['phone'];
    $guests = $data['guests'];
    $date = $data['date'];
    $time = $data['time'];
    $occasion = translateValue($data['occasion'] ?? '', 'occasion');
    $preferences = translateValue($data['preferences'] ?? '', 'preferences');
    $message = $data['message'] ?? 'Nuk ka mesazh shtesë';
    $menuSummary = $data['menuSummary'] ?? '';
    $menuTotal = $data['menuTotal'] ?? '0';
    $paymentMethod = translateValue($data['paymentMethod'] ?? '', 'payment');
    
    $date_formatted = date('d/m/Y', strtotime($date));
    
    $mail->setFrom('noreply@restorantelira.com', 'Restorant Elira');
    $mail->addAddress($email, $name);
    
    $mail->Subject = '📩 REZERVIMI I JUAJ U DËRGUA - Restorant Elira';
    
    $confirmation_body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
            body { font-family: 'Inter', Arial, sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; margin: 0; padding: 20px; }
            .container { max-width: 700px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
            .header { background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 40px 30px; text-align: center; }
            .header h1 { margin: 0; font-size: 28px; font-weight: 700; }
            .content { padding: 40px 30px; }
            .detail-section { background: #f8f9fa; border-radius: 10px; padding: 25px; margin-bottom: 25px; border-left: 4px solid #3498db; }
            .detail-row { display: flex; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e9ecef; }
            .detail-row:last-child { border-bottom: none; }
            .detail-label { font-weight: 600; color: #3498db; width: 160px; flex-shrink: 0; font-size: 14px; }
            .detail-value { flex: 1; font-weight: 500; color: #495057; }
            .footer { background: #2c3e50; padding: 30px; text-align: center; color: #ecf0f1; font-size: 14px; }
            .message-box { background: #fff3cd; padding: 20px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #ffc107; }
            .menu-section { background: #e8f5e8; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #27ae60; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>📩 REZERVIMI I JUAJ U DËRGUA</h1>
                <p>Restorant Elira - Suharekë</p>
            </div>
            <div class='content'>
                <p>I nderuar <strong>$name</strong>,</p>
                
                <p>Faleminderit për rezervimin tuaj në <strong>Restorant Elira</strong>!</p>
                
                <div class='detail-section'>
                    <h3 style='color: #3498db; margin-top: 0; margin-bottom: 20px;'>👤 Informacionet tuaja</h3>
                    <div class='detail-row'>
                        <div class='detail-label'>👤 Emri:</div>
                        <div class='detail-value'><strong>$name</strong></div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>📧 Email:</div>
                        <div class='detail-value'>$email</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>📞 Telefoni:</div>
                        <div class='detail-value'>$phone</div>
                    </div>
                </div>
                
                <div class='detail-section'>
                    <h3 style='color: #3498db; margin-top: 0; margin-bottom: 20px;'>📅 Detajet e rezervimit tuaj</h3>
                    <div class='detail-row'>
                        <div class='detail-label'>👥 Persona:</div>
                        <div class='detail-value'>$guests persona</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>📅 Data:</div>
                        <div class='detail-value'>$date_formatted</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>⏰ Koha:</div>
                        <div class='detail-value'>$time</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>🎉 Rasti:</div>
                        <div class='detail-value'>$occasion</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>⭐ Preferenca të veçanta:</div>
                        <div class='detail-value'>$preferences</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>💳 Mënyra e Pagesës:</div>
                        <div class='detail-value'><strong>$paymentMethod</strong></div>
                    </div>
                </div>";

    // Shto seksionin e menusë nëse ka produkte
    if (!empty($menuSummary)) {
        $confirmation_body .= "
                <div class='menu-section'>
                    <h3 style='color: #27ae60; margin-top: 0; margin-bottom: 15px;'>🍽️ Porositë tuaja nga Menyja</h3>
                    <div class='detail-row'>
                        <div class='detail-label'>📋 Përmbledhja:</div>
                        <div class='detail-value'>$menuSummary</div>
                    </div>
                    <div class='detail-row'>
                        <div class='detail-label'>💰 Totali:</div>
                        <div class='detail-value'><strong>€$menuTotal</strong></div>
                    </div>
                </div>";
    }

    if (!empty($message) && $message !== 'Nuk ka mesazh shtesë') {
        $confirmation_body .= "
                <div class='message-box'>
                    <div style='font-weight: 600; color: #856404; margin-bottom: 10px;'>💬 Mesazhi juaj:</div>
                    <div style='white-space: pre-line;'>$message</div>
                </div>";
    }
    
    $confirmation_body .= "
                <div style='margin-top: 30px;'>
                    <p><strong>⏳ Statusi i rezervimit:</strong><br>
                    Rezervimi juaj është në pritje të konfirmimit. Do t'ju njoftojmë brenda <strong>24 orëve</strong> nëse rezervimi juaj është pranuar.</p>
                    
                    <p><strong>📞 Kontakt:</strong><br>
                    Nëse keni ndonjë pyetje, ju lutemi na kontaktoni në:<br>
                    <strong>Telefon:</strong> +383 49 123 456<br>
                    <strong>Email:</strong> info@restorantelira.com</p>
                    
                    <div style='background: #fff3cd; padding: 15px; border-radius: 8px; text-align: center; border-left: 4px solid #ffc107;'>
                        <p style='margin: 0;'><strong>Do t'ju kontaktojmë së shpejti për konfirmim!</strong></p>
                    </div>
                </div>
            </div>
            <div class='footer'>
                <p><strong>Restorant Elira</strong> - Shije Autentike e Kuzhinës Tradicionale</p>
                <p>📞 +383 49 123 456 | 📍 Rruga e Dëshmorëve, Suharekë</p>
            </div>
        </div>
    </body>
    </html>";
    
    // Versioni tekstual
    $text_body = "REZERVIMI I JUAJ U DËRGUA\n\n";
    $text_body .= "I nderuar $name,\n\n";
    $text_body .= "Faleminderit për rezervimin tuaj në Restorant Elira!\n\n";
    $text_body .= "INFORMACIONET TUAJA:\n";
    $text_body .= "Emri: $name\n";
    $text_body .= "Email: $email\n";
    $text_body .= "Telefon: $phone\n\n";
    $text_body .= "DETAJET E REZERVIMIT:\n";
    $text_body .= "Persona: $guests\n";
    $text_body .= "Data: $date_formatted\n";
    $text_body .= "Koha: $time\n";
    $text_body .= "Rasti: $occasion\n";
    $text_body .= "Preferenca të veçanta: $preferences\n";
    $text_body .= "Pagesa: $paymentMethod\n";
    
    if (!empty($menuSummary)) {
        $text_body .= "\nPOROSITË NGA MENYJA:\n";
        $text_body .= "Përmbledhja: $menuSummary\n";
        $text_body .= "Totali: €$menuTotal\n";
    }
    
    if (!empty($message) && $message !== 'Nuk ka mesazh shtesë') {
        $text_body .= "\nMesazhi juaj: $message\n";
    }
    $text_body .= "\nStatusi: Në pritje të konfirmimit\n";
    $text_body .= "Do t'ju njoftojmë brenda 24 orëve.\n\n";
    $text_body .= "Kontakt: +383 49 123 456\n";
    $text_body .= "Email: info@restorantelira.com\n";
    
    $mail->Body = $confirmation_body;
    $mail->AltBody = $text_body;
    
    $mail->send();
}

function sendConfirmationEmail($name, $email, $phone, $date, $time, $guests, $occasion, $preferences, $message, $menuSummary, $menuTotal, $paymentMethod, $confirmed = true) {
    $mail = new PHPMailer(true);
    
    // Konfigurimi bazë i SMTP
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'idriz.beqiraj@gmail.com';
    $mail->Password   = 'ccib qopi nosz cnvq';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    
    // Konfigurimi për HTML email
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';
    $mail->ContentType = 'text/html; charset=UTF-8';
    
    $mail->setFrom('noreply@restorantelira.com', 'Restorant Elira');
    $mail->addAddress($email, $name);
    
    if ($confirmed) {
        $mail->Subject = '✅ REZERVIMI I JUAJ U PRANUA - Restorant Elira';
        $email_body = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
                body { font-family: 'Inter', Arial, sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; margin: 0; padding: 20px; }
                .container { max-width: 700px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
                .header { background: linear-gradient(135deg, #27ae60, #219653); color: white; padding: 40px 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; font-weight: 700; }
                .content { padding: 40px 30px; }
                .detail-section { background: #f8f9fa; border-radius: 10px; padding: 25px; margin-bottom: 25px; border-left: 4px solid #27ae60; }
                .detail-row { display: flex; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e9ecef; }
                .detail-row:last-child { border-bottom: none; }
                .detail-label { font-weight: 600; color: #27ae60; width: 160px; flex-shrink: 0; font-size: 14px; }
                .detail-value { flex: 1; font-weight: 500; color: #495057; }
                .footer { background: #2c3e50; padding: 30px; text-align: center; color: #ecf0f1; font-size: 14px; }
                .message-box { background: #fff3cd; padding: 20px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #ffc107; }
                .menu-section { background: #e8f5e8; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #27ae60; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🎉 REZERVIMI I JUAJ U PRANUA!</h1>
                    <p>Jeni të mirëseardhur në Restorant Elira</p>
                </div>
                <div class='content'>
                    <p>I nderuar <strong>$name</strong>,</p>
                    <p>Me gëzim ju njoftojmë se rezervimi juaj është <strong>pranuar me sukses!</strong></p>
                    
                    <div class='detail-section'>
                        <h3 style='color: #27ae60; margin-top: 0; margin-bottom: 20px;'>👤 Informacionet tuaja</h3>
                        <div class='detail-row'>
                            <div class='detail-label'>👤 Emri:</div>
                            <div class='detail-value'><strong>$name</strong></div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>📧 Email:</div>
                            <div class='detail-value'>$email</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>📞 Telefoni:</div>
                            <div class='detail-value'>$phone</div>
                        </div>
                    </div>
                    
                    <div class='detail-section'>
                        <h3 style='color: #27ae60; margin-top: 0; margin-bottom: 20px;'>📅 Detajet e rezervimit tuaj</h3>
                        <div class='detail-row'>
                            <div class='detail-label'>👥 Persona:</div>
                            <div class='detail-value'>$guests persona</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>📅 Data:</div>
                            <div class='detail-value'>$date</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>⏰ Koha:</div>
                            <div class='detail-value'>$time</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>🎉 Rasti:</div>
                            <div class='detail-value'>$occasion</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>⭐ Preferenca të veçanta:</div>
                            <div class='detail-value'>$preferences</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>💳 Mënyra e Pagesës:</div>
                            <div class='detail-value'><strong>$paymentMethod</strong></div>
                        </div>
                    </div>";

        // Shto seksionin e menusë nëse ka produkte
        if (!empty($menuSummary)) {
            $email_body .= "
                    <div class='menu-section'>
                        <h3 style='color: #27ae60; margin-top: 0; margin-bottom: 15px;'>🍽️ Porositë tuaja nga Menyja</h3>
                        <div class='detail-row'>
                            <div class='detail-label'>📋 Përmbledhja:</div>
                            <div class='detail-value'>$menuSummary</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>💰 Totali:</div>
                            <div class='detail-value'><strong>€$menuTotal</strong></div>
                        </div>
                    </div>";
        }

        if (!empty($message) && $message !== 'Nuk ka mesazh shtesë') {
            $email_body .= "
                    <div class='message-box'>
                        <div style='font-weight: 600; color: #856404; margin-bottom: 10px;'>💬 Mesazhi juaj:</div>
                        <div style='white-space: pre-line;'>$message</div>
                    </div>";
        }
        
        $email_body .= "
                    <div style='margin-top: 30px;'>
                        <p><strong>📍 Vendndodhja:</strong><br>
                        <strong>Restorant Elira</strong><br>
                        Rruga e Dëshmorëve, Suharekë</p>
                        
                        <p><strong>📞 Kontakt:</strong><br>
                        Nëse keni ndonjë pyetje, na kontaktoni në:<br>
                        <strong>Telefon:</strong> +383 49 123 456<br>
                        <strong>Email:</strong> info@restorantelira.com</p>
                        
                        <div style='background: #d4edda; padding: 15px; border-radius: 8px; text-align: center; border-left: 4px solid #27ae60;'>
                            <p style='margin: 0;'><strong>Shpresojmë t'ju shohim së shpejti!</strong></p>
                        </div>
                    </div>
                </div>
                <div class='footer'>
                    <p><strong>Restorant Elira</strong> - Shije Autentike e Kuzhinës Tradicionale</p>
                    <p>📞 +383 49 123 456 | 📍 Rruga e Dëshmorëve, Suharekë</p>
                </div>
            </div>
        </body>
        </html>";
        
        // Versioni tekstual
        $text_body = "REZERVIMI I JUAJ U PRANUA!\n\n";
        $text_body .= "I nderuar $name,\n\n";
        $text_body .= "Rezervimi juaj eshte pranuar me sukses!\n\n";
        $text_body .= "INFORMACIONET TUAJA:\n";
        $text_body .= "Emri: $name\n";
        $text_body .= "Email: $email\n";
        $text_body .= "Telefon: $phone\n\n";
        $text_body .= "DETAJET E REZERVIMIT:\n";
        $text_body .= "Persona: $guests\n";
        $text_body .= "Data: $date\n";
        $text_body .= "Koha: $time\n";
        $text_body .= "Rasti: $occasion\n";
        $text_body .= "Preferenca të veçanta: $preferences\n";
        $text_body .= "Pagesa: $paymentMethod\n";
        
        if (!empty($menuSummary)) {
            $text_body .= "\nPOROSITË NGA MENYJA:\n";
            $text_body .= "Përmbledhja: $menuSummary\n";
            $text_body .= "Totali: €$menuTotal\n";
        }
        
        if (!empty($message) && $message !== 'Nuk ka mesazh shtesë') {
            $text_body .= "Mesazhi juaj: $message\n";
        }
        $text_body .= "\nVENDNDODHJA:\n";
        $text_body .= "Restorant Elira\n";
        $text_body .= "Rruga e Deshmorëve, Suharekë\n\n";
        $text_body .= "Kontakt: +383 49 123 456\n";
        $text_body .= "Email: info@restorantelira.com\n\n";
        $text_body .= "Shpresojme t'ju shohim se shpejti!\n";
        $text_body .= "Restorant Elira";
        
    } else {
        $mail->Subject = '❌ REZERVIMI I JUAJ U REFUZUAR - Restorant Elira';
        $email_body = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
                body { font-family: 'Inter', Arial, sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; margin: 0; padding: 20px; }
                .container { max-width: 700px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
                .header { background: linear-gradient(135deg, #e74c3c, #c0392b); color: white; padding: 40px 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; font-weight: 700; }
                .content { padding: 40px 30px; }
                .detail-section { background: #f8f9fa; border-radius: 10px; padding: 25px; margin-bottom: 25px; border-left: 4px solid #e74c3c; }
                .detail-row { display: flex; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e9ecef; }
                .detail-row:last-child { border-bottom: none; }
                .detail-label { font-weight: 600; color: #e74c3c; width: 160px; flex-shrink: 0; font-size: 14px; }
                .detail-value { flex: 1; font-weight: 500; color: #495057; }
                .footer { background: #2c3e50; padding: 30px; text-align: center; color: #ecf0f1; font-size: 14px; }
                .message-box { background: #fff3cd; padding: 20px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #ffc107; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>😔 REZERVIMI I JUAJ U REFUZUAR</h1>
                    <p>Restorant Elira - Suharekë</p>
                </div>
                <div class='content'>
                    <p>I nderuar <strong>$name</strong>,</p>
                    <p>Na vjen keq t'ju njoftojmë se rezervimi juaj për <strong>$date në orën $time</strong> nuk mund të pranohet.</p>
                    
                    <div class='detail-section'>
                        <h3 style='color: #e74c3c; margin-top: 0; margin-bottom: 20px;'>👤 Informacionet tuaja</h3>
                        <div class='detail-row'>
                            <div class='detail-label'>👤 Emri:</div>
                            <div class='detail-value'><strong>$name</strong></div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>📧 Email:</div>
                            <div class='detail-value'>$email</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>📞 Telefoni:</div>
                            <div class='detail-value'>$phone</div>
                        </div>
                    </div>
                    
                    <div class='detail-section'>
                        <h3 style='color: #e74c3c; margin-top: 0; margin-bottom: 20px;'>📅 Detajet e rezervimit tuaj</h3>
                        <div class='detail-row'>
                            <div class='detail-label'>👥 Persona:</div>
                            <div class='detail-value'>$guests persona</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>📅 Data:</div>
                            <div class='detail-value'>$date</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>⏰ Koha:</div>
                            <div class='detail-value'>$time</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>🎉 Rasti:</div>
                            <div class='detail-value'>$occasion</div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>⭐ Preferenca të veçanta:</div>
                            <div class='detail-value'>$preferences</div>
                        </div>
                    </div>";

        if (!empty($message) && $message !== 'Nuk ka mesazh shtesë') {
            $email_body .= "
                    <div class='message-box'>
                        <div style='font-weight: 600; color: #856404; margin-bottom: 10px;'>💬 Mesazhi juaj:</div>
                        <div style='white-space: pre-line;'>$message</div>
                    </div>";
        }
        
        $email_body .= "
                    <div style='margin-top: 30px;'>
                        <h3 style='color: #e74c3c; margin-top: 0;'>Arsyeja e mundshme:</h3>
                        <div style='background: #f8d7da; padding: 20px; border-radius: 8px; border-left: 4px solid #e74c3c;'>
                            <p style='margin: 0 0 10px 0;'>• Kapaciteti i plotë për këtë datë</p>
                            <p style='margin: 0 0 10px 0;'>• Mbyllje e jashtëzakonshme</p>
                            <p style='margin: 0;'>• Event privat</p>
                        </div>
                        
                        <p style='margin-top: 20px;'><strong>🔄 Ju lutemi provoni një datë tjetër:</strong><br>
                        Na kontaktoni për të rezervuar për një datë tjetër:</p>
                        <p><strong>📞 Telefon:</strong> +383 49 123 456<br>
                        <strong>📧 Email:</strong> info@restorantelira.com</p>
                        
                        <div style='background: #fff3cd; padding: 15px; border-radius: 8px; text-align: center; border-left: 4px solid #ffc107;'>
                            <p style='margin: 0;'><strong>Faleminderit për kuptimin tuaj!</strong></p>
                        </div>
                    </div>
                </div>
                <div class='footer'>
                    <p><strong>Restorant Elira</strong> - Shije Autentike e Kuzhinës Tradicionale</p>
                    <p>📞 +383 49 123 456 | 📍 Rruga e Dëshmorëve, Suharekë</p>
                </div>
            </div>
        </body>
        </html>";
        
        // Versioni tekstual
        $text_body = "REZERVIMI I JUAJ U REFUZUAR\n\n";
        $text_body .= "I nderuar $name,\n\n";
        $text_body .= "Rezervimi juaj per $date ne oren $time u refuzua.\n\n";
        $text_body .= "INFORMACIONET TUAJA:\n";
        $text_body .= "Emri: $name\n";
        $text_body .= "Email: $email\n";
        $text_body .= "Telefon: $phone\n\n";
        $text_body .= "DETAJET E REZERVIMIT:\n";
        $text_body .= "Persona: $guests\n";
        $text_body .= "Data: $date\n";
        $text_body .= "Koha: $time\n";
        $text_body .= "Rasti: $occasion\n";
        $text_body .= "Preferenca të veçanta: $preferences\n";
        if (!empty($message) && $message !== 'Nuk ka mesazh shtesë') {
            $text_body .= "Mesazhi juaj: $message\n";
        }
        $text_body .= "\nARsyeja e mundshme:\n";
        $text_body .= "- Kapaciteti i plotë për këtë datë\n";
        $text_body .= "- Mbyllje e jashtëzakonshme\n";
        $text_body .= "- Event privat\n\n";
        $text_body .= "Ju lutem provoni nje date tjeter.\n";
        $text_body .= "Kontakt: +383 49 123 456\n";
        $text_body .= "Email: info@restorantelira.com\n\n";
        $text_body .= "Faleminderit per kuptimin!\n";
        $text_body .= "Restorant Elira";
    }
    
    $mail->Body = $email_body;
    $mail->AltBody = $text_body;
    
    $mail->send();
}

function showConfirmationPage($confirmed, $name, $date, $time) {
    if ($confirmed) {
        echo "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Rezervimi u Pranua - Restorant Elira</title>
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
                body { font-family: 'Inter', Arial, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 0; padding: 20px; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
                .container { background: white; padding: 50px; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); text-align: center; max-width: 500px; }
                .success-icon { font-size: 80px; color: #27ae60; margin-bottom: 20px; }
                h1 { color: #27ae60; margin-bottom: 20px; }
                p { color: #666; line-height: 1.6; margin-bottom: 10px; }
                .details { background: #e8f5e8; padding: 20px; border-radius: 10px; margin: 20px 0; border-left: 4px solid #27ae60; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='success-icon'>✅</div>
                <h1>Rezervimi u Pranua!</h1>
                <p>Klienti <strong>$name</strong> është njoftuar me sukses.</p>
                
                <div class='details'>
                    <p><strong>Data:</strong> $date</p>
                    <p><strong>Koha:</strong> $time</p>
                </div>
                
                <p>Faqja mund të mbyllet tani.</p>
            </div>
        </body>
        </html>";
    } else {
        echo "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Rezervimi u Refuzua - Restorant Elira</title>
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
                body { font-family: 'Inter', Arial, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 0; padding: 20px; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
                .container { background: white; padding: 50px; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); text-align: center; max-width: 500px; }
                .error-icon { font-size: 80px; color: #e74c3c; margin-bottom: 20px; }
                h1 { color: #e74c3c; margin-bottom: 20px; }
                p { color: #666; line-height: 1.6; margin-bottom: 10px; }
                .details { background: #f8d7da; padding: 20px; border-radius: 10px; margin: 20px 0; border-left: 4px solid #e74c3c; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='error-icon'>❌</div>
                <h1>Rezervimi u Refuzua!</h1>
                <p>Klienti <strong>$name</strong> është njoftuar për refuzimin.</p>
                
                <div class='details'>
                    <p><strong>Data:</strong> $date</p>
                    <p><strong>Koha:</strong> $time</p>
                </div>
                
                <p>Faqja mund të mbyllet tani.</p>
            </div>
        </body>
        </html>";
    }
}

function showErrorPage($message) {
    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Gabim - Restorant Elira</title>
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
            body { font-family: 'Inter', Arial, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 0; padding: 20px; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
            .container { background: white; padding: 50px; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); text-align: center; max-width: 500px; }
            .error-icon { font-size: 80px; color: #e74c3c; margin-bottom: 20px; }
            h1 { color: #e74c3c; margin-bottom: 20px; }
            p { color: #666; line-height: 1.6; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='error-icon'>⚠️</div>
            <h1>Gabim</h1>
            <p>$message</p>
        </div>
    </body>
    </html>";
}
?>