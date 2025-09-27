<?php
// Start session to maintain data across redirects
session_start();

// Configuration
$uncappedApiUrl = "https://affiliates.uncappednetwork.com/api/v1/leads/new";
$uncappedApiKey = "UCPa3877bd2dcf56566c981f695d8d00a441804ac85"; // Replace with your Uncapped API key
$uncappedUserId = "01948400-cb70-709b-b901-9f6e5f0ca4d4"; // Replace with your Uncapped User ID
$thankYouPage = "https://eazystore.online/thankyou-comm/"; // Thank you page URL

// Make.com webhook URL
$makeWebhookUrl = "https://hook.eu2.make.com/l9opeuo1tm0s7toh7po707e6zp74e4cc";

// Meta Pixel Configuration
$metaPixelId = "614928097760903"; // Replace with your Meta Pixel ID
$metaAccessToken = "EAAXvat5j8awBOySci76ZATOpDSyGsAhw90ZAjwOk2irIEZCYgeymZCdVER0EnkUiAEAIRQuZCUgg5MQZC3BzaxRZCnOaUBuoOYto8ZAqgkG3V6ZAdaCmoE3OSbjvIOvJq3KJKMS9nFz0xi5n5eZCluGili6LPruiLCSicRTV0ZAisIT3FQ4optiJQrX70ezepzxtwZDZD"; // Replace with your Meta Access Token

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate phone number
    $phone = isset($_POST['tel']) ? $_POST['tel'] : '';
    $phone = preg_replace('/[^0-9+]/', '', $phone); // Remove non-numeric characters except +
    
    if (strlen($phone) < 10 || strlen($phone) > 15) {
        // Invalid phone number, redirect back to form with error
        header("Location: index.html?error=invalid_phone");
        exit;
    }
    
    // Collect all form data
    $formData = $_POST;
    
    // Add IP address and user agent
    $formData['ip'] = $_SERVER['REMOTE_ADDR'];
    $formData['ua'] = $_SERVER['HTTP_USER_AGENT'];
    
    // Log the form submission (optional)
    error_log("Form submission: " . json_encode($formData));
    
    // Send data to Uncapped
    $uncappedResponse = sendToUncapped($uncappedApiUrl, $uncappedApiKey, $uncappedUserId, $formData);
    
    // Get lead status from Uncapped response
    $leadStatus = isset($uncappedResponse['message']) ? $uncappedResponse['message'] : 'UNKNOWN';
    $leadId = isset($uncappedResponse['leadId']) ? $uncappedResponse['leadId'] : '';
    $clickId = isset($uncappedResponse['clickid']) ? $uncappedResponse['clickid'] : '';
    
    // Prepare data for Make.com
    $makeData = [
        // Include the three main form fields
        'name' => isset($formData['name']) ? $formData['name'] : '',
        'phone' => isset($formData['tel']) ? $formData['tel'] : '',
        'address' => isset($formData['street-address']) ? $formData['street-address'] : '',
        
        // Include lead status and ID from Uncapped
        'status' => $leadStatus,
        'lead_id' => $leadId,
        'click_id' => $clickId,
        
        // Include other useful information
        'ip_address' => $formData['ip'],
        'user_agent' => $formData['ua'],
        'timestamp' => date('Y-m-d H:i:s'),
        
        // Include tracking parameters if available
        'utm_source' => isset($formData['utm_source']) ? $formData['utm_source'] : '',
        'utm_medium' => isset($formData['utm_medium']) ? $formData['utm_medium'] : '',
        'utm_campaign' => isset($formData['utm_campaign']) ? $formData['utm_campaign'] : '',
        'utm_term' => isset($formData['utm_term']) ? $formData['utm_term'] : '',
        'utm_content' => isset($formData['utm_content']) ? $formData['utm_content'] : '',
        'clickid' => isset($formData['clickid']) ? $formData['clickid'] : '',
        'subid' => isset($formData['subid']) ? $formData['subid'] : '',
        'offer_id' => isset($formData['offer']) ? $formData['offer'] : '',
        'lp_id' => isset($formData['lp']) ? $formData['lp'] : '',
        'form_id' => isset($formData['form_id']) ? $formData['form_id'] : ''
    ];
    
    // Send data to Make.com webhook
    $makeResponse = sendToMakeWebhook($makeWebhookUrl, $makeData);
    
    // Log Make.com response
    error_log("Make.com webhook response: " . json_encode($makeResponse));
    
    // Send data to Meta Conversion API ONLY if status is OK
    if ($leadStatus === 'OK') {
        sendToMetaConversionAPI($metaPixelId, $metaAccessToken, $formData, $uncappedResponse);
        error_log("Meta Conversion API called for OK lead status");
    } else {
        error_log("Skipping Meta Conversion API for non-OK lead status: " . $leadStatus);
    }
    
    // Store response data for use on thank you page
    $_SESSION['lead_data'] = $uncappedResponse;
    
    // Redirect to thank you page with lead ID as parameter
    header("Location: $thankYouPage?lead_id=" . urlencode($leadId) . "&status=" . urlencode($leadStatus));
    exit;
} else {
    // If not a POST request, redirect to the form
    header("Location: index.html");
    exit;
}

/**
 * Send data to Uncapped API
 * 
 * @param string $url The Uncapped API URL
 * @param string $apiKey The Uncapped API key
 * @param string $userId The Uncapped User ID
 * @param array $data The form data to send
 * @return array The response from Uncapped
 */
function sendToUncapped($url, $apiKey, $userId, $data) {
    // Create a copy of data to avoid modifying the original
    $postData = $data;
    
    // Remove form_id as it's not needed for Uncapped API
    if (isset($postData['form_id'])) {
        unset($postData['form_id']);
    }
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "x-api-key: $apiKey",
        "x-user-id: $userId",
        "Content-Type: application/x-www-form-urlencoded"
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        error_log("Uncapped API Error: " . curl_error($ch));
    }
    
    curl_close($ch);
    
    // Parse response if it's JSON
    $responseData = [];
    if ($response) {
        $responseData = json_decode($response, true) ?: [];
        
        // Log the Uncapped response
        error_log("Uncapped API Response: " . $response);
    }
    
    return $responseData;
}

/**
 * Send data to Make.com webhook
 * 
 * @param string $url The Make.com webhook URL
 * @param array $data The data to send
 * @return array The response from Make.com
 */
function sendToMakeWebhook($url, $data) {
    // Convert data to JSON
    $jsonData = json_encode($data);
    
    // Initialize cURL session
    $ch = curl_init($url);
    
    // Set cURL options
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($jsonData)
    ]);
    
    // Execute cURL request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    // Check for errors
    if (curl_errno($ch)) {
        error_log("Make.com Webhook Error: " . curl_error($ch));
    }
    
    curl_close($ch);
    
    // Parse response if it's JSON
    $responseData = [];
    if ($response) {
        $responseData = json_decode($response, true) ?: [];
        
        // Log the Make.com response
        error_log("Make.com Webhook Response: " . $response);
    }
    
    return [
        'http_code' => $httpCode,
        'response' => $responseData
    ];
}

/**
 * Send data to Meta Conversion API
 * 
 * @param string $pixelId The Meta Pixel ID
 * @param string $accessToken The Meta Access Token
 * @param array $formData The form data
 * @param array $uncappedResponse The response from Uncapped
 */
function sendToMetaConversionAPI($pixelId, $accessToken, $formData, $uncappedResponse) {
    // Skip if we don't have a valid pixel ID or access token
    if (empty($pixelId) || $pixelId === 'YOUR_PIXEL_ID' || empty($accessToken) || $accessToken === 'YOUR_ACCESS_TOKEN') {
        error_log("Meta Conversion API: Missing pixel ID or access token");
        return;
    }
    
    // Prepare event data
    $eventTime = time();
    $userData = [
        'em' => isset($formData['email']) ? hash('sha256', strtolower($formData['email'])) : null,
        'ph' => isset($formData['tel']) ? hash('sha256', preg_replace('/[^0-9]/', '', $formData['tel'])) : null,
        'fn' => isset($formData['name']) ? hash('sha256', strtolower($formData['name'])) : null,
        'client_ip_address' => $formData['ip'],
        'client_user_agent' => $formData['ua'],
    ];
    
    // Remove null values
    $userData = array_filter($userData);
    
    // Get Facebook click ID if available
    $fbclid = isset($formData['fbclid']) ? $formData['fbclid'] : null;
    
    // Prepare custom data
    $customData = [
        'value' => 1.00,
        'currency' => 'USD',
        'content_name' => 'Lead Form Submission',
        'content_category' => 'Form',
        'status' => 'OK', // Only sending for OK status
        'form_id' => isset($formData['form_id']) ? $formData['form_id'] : ''
    ];
    
    // Prepare the event data
    $eventData = [
        'data' => [
            [
                'event_name' => 'Lead',
                'event_time' => $eventTime,
                'action_source' => 'website',
                'user_data' => $userData,
                'custom_data' => $customData
            ]
        ],
        'access_token' => $accessToken
    ];
    
    // Add Facebook click ID if available
    if ($fbclid) {
        $eventData['data'][0]['user_data']['fbc'] = 'fb.1.' . $eventTime . '.' . $fbclid;
    }
    
    // Add campaign parameters if available
    if (isset($formData['utm_source'])) {
        $eventData['data'][0]['custom_data']['utm_source'] = $formData['utm_source'];
    }
    if (isset($formData['utm_medium'])) {
        $eventData['data'][0]['custom_data']['utm_medium'] = $formData['utm_medium'];
    }
    if (isset($formData['utm_campaign'])) {
        $eventData['data'][0]['custom_data']['utm_campaign'] = $formData['utm_campaign'];
    }
    
    // Convert to JSON
    $jsonData = json_encode($eventData);
    
    // Send to Meta Conversion API
    $ch = curl_init("https://graph.facebook.com/v17.0/$pixelId/events");
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    
    $response = curl_exec($ch);
    
    if (curl_errno($ch)) {
        error_log("Meta Conversion API Error: " . curl_error($ch));
    } else {
        error_log("Meta Conversion API Response: " . $response);
    }
    
    curl_close($ch);
}
?>
