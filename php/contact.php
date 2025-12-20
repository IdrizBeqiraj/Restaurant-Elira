<?php
// Aktivizo error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Përfshij PHPMailer manualisht
require '../PHPMailer-master/src/PHPMailer.php';
require '../PHPMailer-master/src/SMTP.php';
require '../PHPMailer-master/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Funksioni për gjenerimin e token-it të konfirmimit për kontakt
function generateContactToken($data) {
    return md5($data['email'] . $data['subject'] . time());
}

// Funksioni për përkthimin e vlerave
function translateContactValue($value, $type) {
    if (empty($value)) {
        return 'Nuk është specifikuar';
    }
    
    $translations = [
        'subject' => [
            'reservation' => '📅 Rezervim',
            'question' => '❓ Pyetje',
            'complaint' => '⚠️ Ankim',
            'compliment' => '⭐ Kompliment',
            'other' => '📝 Tjetër'
        ]
    ];
    
    return $translations[$type][$value] ?? $value;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Nëse është konfirmim i kontaktit
    if (isset($_GET['action']) && $_GET['action'] === 'responded') {
        $token = $_GET['token'] ?? '';
        
        if (empty($token)) {
            echo "Token i pavlefshëm!";
            exit;
        }
        
        // Simulojmë të dhënat e kontaktit
        $contact_data = [
            'name' => 'Klient Test',
            'email' => 'idriz.beqiraj@gmail.com',
            'subject' => 'Pyetje'
        ];
        
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'idriz.beqiraj@gmail.com';
            $mail->Password   = 'ccib qopi nosz cnvq';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            
            // Dërgo konfirmim tek klienti
            $mail->setFrom('noreply@restorantelira.com', 'Restorant Elira');
            $mail->addAddress($contact_data['email'], $contact_data['name']);
            
            $mail->isHTML(true);
            $mail->Subject = '✅ MESAZHI JUAJ U PËRGJIGJ - Restorant Elira';
            
            $email_body = "
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset='UTF-8'>
                <style>
                    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
                    body { font-family: 'Inter', Arial, sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; margin: 0; padding: 20px; }
                    .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
                    .header { background: linear-gradient(135deg, #27ae60, #219653); color: white; padding: 40px 30px; text-align: center; }
                    .header h1 { margin: 0; font-size: 28px; font-weight: 700; }
                    .content { padding: 40px 30px; }
                    .footer { background: #2c3e50; padding: 30px; text-align: center; color: #ecf0f1; font-size: 14px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>✅ MESAZHI JUAJ U PËRGJIGJ</h1>
                        <p>Restorant Elira - Suharekë</p>
                    </div>
                    <div class='content'>
                        <p>I nderuar <strong>{$contact_data['name']}</strong>,</p>
                        
                        <p>Ky email shërben si <strong>konfirmim</strong> që mesazhi juaj me subjekt <strong>\"{$contact_data['subject']}\"</strong> është përgjigjur nga stafi ynë.</p>
                        
                        <div style='background: #e8f5e8; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #27ae60;'>
                            <h3 style='color: #27ae60; margin-top: 0;'>📞 Kontakt i shpejtë:</h3>
                            <p><strong>Telefon:</strong> +383 49 123 456</p>
                            <p><strong>Email:</strong> info@restorantelira.com</p>
                            <p><strong>Orari:</strong> E Hënë - E Diel: 10:00 - 23:00</p>
                        </div>
                        
                        <p>Nëse keni ndonjë pyetje tjetër, mos hezitoni të na kontaktoni përsëri!</p>
                    </div>
                    <div class='footer'>
                        <p><strong>Restorant Elira</strong><br>Shije Autentike e Kuzhinës Tradicionale</p>
                    </div>
                </div>
            </body>
            </html>";
            
            $mail->Body = $email_body;
            $mail->send();
            
            echo "<h1 style='text-align: center; color: #27ae60; margin-top: 50px;'>✅ Kontakti u shënuar si i përgjigjur!</h1>";
            echo "<p style='text-align: center;'>Klienti është njoftuar me email.</p>";
            
        } catch (Exception $e) {
            echo "Gabim në dërgimin e email-it: " . $e->getMessage();
        }
        
        exit;
    }
    
    // Kodi i mëparshëm për kontakte të reja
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
    
    $name = isset($data['name']) ? trim($data['name']) : '';
    $email = isset($data['email']) ? trim($data['email']) : '';
    $phone = isset($data['phone']) ? trim($data['phone']) : '';
    $subject = isset($data['subject']) ? trim($data['subject']) : '';
    $message = isset($data['message']) ? trim($data['message']) : '';
    
    // Validimi
    $errors = [];
    if (empty($name)) $errors[] = "Emri është i detyrueshëm";
    if (empty($email)) $errors[] = "Email-i është i detyrueshëm";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email-i nuk është valid";
    if (empty($subject)) $errors[] = "Subjekti është i detyrueshëm";
    if (empty($message)) $errors[] = "Mesazhi është i detyrueshëm";
    
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }
    
    // Përkthimi i subjektit
    $subject_display = translateContactValue($subject, 'subject');
    
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'idriz.beqiraj@gmail.com';
        $mail->Password   = 'ccib qopi nosz cnvq';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Gjenero token për konfirmim
        $respond_token = generateContactToken($data);
        $respond_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/contact.php?action=responded&token=" . $respond_token;
        
        $mail->setFrom('noreply@restorantelira.com', 'Restorant Elira');
        $mail->addAddress('idriz.beqiraj@gmail.com', 'Restorant Elira');
        $mail->addReplyTo($email, $name);
        
        $mail->isHTML(true);
        $mail->Subject = "$subject_display - MESAZH I RI - Restorant Elira";
        
        $email_body = "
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
                .sender-info { background: #e8f4fd; border-radius: 10px; padding: 25px; margin-bottom: 25px; border-left: 4px solid #3498db; }
                .detail-row { display: flex; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #d1ecf1; }
                .detail-row:last-child { border-bottom: none; }
                .detail-label { font-weight: 600; color: #3498db; width: 120px; flex-shrink: 0; font-size: 14px; }
                .detail-value { flex: 1; font-weight: 500; color: #495057; }
                .message-box { background: #f8f9fa; padding: 25px; border-radius: 10px; margin-top: 25px; border-left: 4px solid #e74c3c; }
                .action-buttons { text-align: center; margin: 30px 0; }
                .btn { display: inline-block; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 16px; transition: all 0.3s ease; background: #27ae60; color: white; }
                .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
                .footer { background: #2c3e50; padding: 30px; text-align: center; color: #ecf0f1; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>📩 MESAZH I RI NGA WEBSITE</h1>
                    <p>Restorant Elira - Suharekë</p>
                </div>
                <div class='content'>
                    <div class='sender-info'>
                        <h3 style='color: #3498db; margin-top: 0; margin-bottom: 20px;'>👤 Informacionet e Dërguesit</h3>
                        <div class='detail-row'>
                            <div class='detail-label'>👤 Emri:</div>
                            <div class='detail-value'><strong>$name</strong></div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>📧 Email:</div>
                            <div class='detail-value'>$email</div>
                        </div>";
        
        if (!empty($phone)) {
            $email_body .= "
                        <div class='detail-row'>
                            <div class='detail-label'>📞 Telefoni:</div>
                            <div class='detail-value'>$phone</div>
                        </div>";
        }
        
        $email_body .= "
                        <div class='detail-row'>
                            <div class='detail-label'>🏷️ Subjekti:</div>
                            <div class='detail-value'>
                                $subject_display
                                <span style='display: inline-block; background: #3498db; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; margin-left: 8px;'>$subject</span>
                            </div>
                        </div>
                        <div class='detail-row'>
                            <div class='detail-label'>🕒 Data:</div>
                            <div class='detail-value'>" . date('d/m/Y H:i:s') . "</div>
                        </div>
                    </div>
                    
                    <div class='message-box'>
                        <h3 style='color: #e74c3c; margin-top: 0; margin-bottom: 15px;'>💬 Mesazhi:</h3>
                        <div style='white-space: pre-line; line-height: 1.8; color: #2c3e50; font-size: 15px; background: white; padding: 20px; border-radius: 8px; border: 1px solid #e9ecef;'>
                            $message
                        </div>
                    </div>
                    
                    <div class='action-buttons'>
                        <h3 style='color: #2c3e50; margin-bottom: 20px;'>Shënoje këtë mesazh si të përgjigjur:</h3>
                        <a href='$respond_url' class='btn'>✅ SHËNOJ SI TË PËRGJIGJUR</a>
                    </div>
                    
                    <div style='background: #e8f4fd; padding: 15px; border-radius: 8px; text-align: center;'>
                        <p style='margin: 0; color: #3498db; font-weight: 500;'>
                            ⏰ Ju keni 24 orë për t'iu përgjigjur këtij mesazhi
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
        
        $mail->Body = $email_body;
        $mail->send();
        
        // Dërgo email konfirmimi tek klienti
        $mail_confirmation = new PHPMailer(true);
        $mail_confirmation->isSMTP();
        $mail_confirmation->Host       = 'smtp.gmail.com';
        $mail_confirmation->SMTPAuth   = true;
        $mail_confirmation->Username   = 'idriz.beqiraj@gmail.com';
        $mail_confirmation->Password   = 'ccib qopi nosz cnvq';
        $mail_confirmation->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail_confirmation->Port       = 587;
        
        $mail_confirmation->setFrom('noreply@restorantelira.com', 'Restorant Elira');
        $mail_confirmation->addAddress($email, $name);
        
        $mail_confirmation->isHTML(true);
        $mail_confirmation->Subject = '📩 MESAZHI JUAJ U PRANUA - Restorant Elira';
        
        $confirmation_body = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
                body { font-family: 'Inter', Arial, sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; margin: 0; padding: 20px; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
                .header { background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 40px 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; font-weight: 700; }
                .content { padding: 40px 30px; }
                .footer { background: #2c3e50; padding: 30px; text-align: center; color: #ecf0f1; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>📩 MESAZHI JUAJ U PRANUA</h1>
                    <p>Restorant Elira - Suharekë</p>
                </div>
                <div class='content'>
                    <p>I nderuar <strong>$name</strong>,</p>
                    
                    <p>Faleminderit për mesazhin tuaj me subjekt <strong>\"$subject_display\"</strong>. Mesazhi juaj është pranuar me sukses dhe do t'ju përgjigjemi brenda <strong>24 orëve</strong>.</p>
                    
                    <div style='background: #e8f4fd; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3498db;'>
                        <h3 style='color: #3498db; margin-top: 0;'>📞 Kontakt i shpejtë:</h3>
                        <p><strong>Telefon:</strong> +383 49 123 456</p>
                        <p><strong>Email:</strong> info@restorantelira.com</p>
                        <p><strong>Orari:</strong> E Hënë - E Diel: 10:00 - 23:00</p>
                    </div>
                    
                    <p style='background: #fff3cd; padding: 15px; border-radius: 8px; text-align: center; border-left: 4px solid #ffc107;'>
                        <strong>Do t'ju kontaktojmë së shpejti!</strong>
                    </p>
                </div>
                <div class='footer'>
                    <p><strong>Restorant Elira</strong><br>Shije Autentike e Kuzhinës Tradicionale</p>
                </div>
            </div>
        </body>
        </html>";
        
        $mail_confirmation->Body = $confirmation_body;
        $mail_confirmation->send();
        
        echo json_encode([
            'success' => true,
            'message' => 'Faleminderit për mesazhin tuaj! Do t\'ju përgjigjemi brenda 24 orëve.'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'errors' => ["Gabim në dërgimin e mesazhit. Ju lutemi provoni përsëri."]
        ]);
    }
    
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'errors' => ['Metoda e lejuar është vetëm POST']
    ]);
}
?>