<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Diafat\Config\Database;
use Diafat\Models\Hotel;

// Colored Output Helpers
function pass($msg) { echo "\033[32m[PASS] $msg\033[0m\n"; }
function fail($msg) { echo "\033[31m[FAIL] $msg\033[0m\n"; }
function info($msg) { echo "\033[36m[INFO] $msg\033[0m\n"; }
function section($msg) { echo "\n\033[1;33m=== $msg ===\033[0m\n"; }

$totalTests = 0;
$passedTests = 0;

function runTest($name, $callback) {
    global $totalTests, $passedTests;
    $totalTests++;
    try {
        $result = $callback();
        if ($result) {
            pass($name);
            $passedTests++;
        } else {
            fail($name);
        }
    } catch (Exception $e) {
        fail("$name - Exception: " . $e->getMessage());
    }
}

// ==========================================
// 1. DATABASE CONNECTION TESTS
// ==========================================
section("Database Connectivity");

runTest("Connect to Database", function() {
    $pdo = Database::getConnection();
    return $pdo instanceof PDO;
});

runTest("Check Tables Existence", function() {
    $pdo = Database::getConnection();
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $required = ['Hotel', 'User', 'Room', 'Booking', 'Amenity'];
    
    // Case-insensitive check because of the view fix
    $tablesLower = array_map('strtolower', $tables);
    $missing = [];
    foreach ($required as $tbl) {
        if (!in_array(strtolower($tbl), $tablesLower)) {
            $missing[] = $tbl;
        }
    }
    
    if (!empty($missing)) {
        throw new Exception("Missing tables: " . implode(', ', $missing));
    }
    return true;
});

// ==========================================
// 2. DATA INTEGRITY TESTS
// ==========================================
section("Data Integrity");

runTest("Count Hotels (Should be > 0)", function() {
    $pdo = Database::getConnection();
    $count = $pdo->query("SELECT COUNT(*) FROM Hotel")->fetchColumn();
    info("Total Hotels Found: $count");
    return $count > 0;
});

runTest("Count Hotels in Makkah (Should be > 0)", function() {
    $pdo = Database::getConnection();
    $count = $pdo->query("SELECT COUNT(*) FROM Hotel WHERE city = 'makkah' OR city = 'مكة المكرمة'")->fetchColumn();
    info("Makkah Hotels Found: $count");
    return $count > 0;
});

runTest("Data Quality - Check Names", function() {
    $pdo = Database::getConnection();
    $invalid = $pdo->query("SELECT COUNT(*) FROM Hotel WHERE name IS NULL OR name = ''")->fetchColumn();
    return $invalid == 0;
});

// ==========================================
// 3. INTERNAL MODEL TESTS
// ==========================================
section("Model Logic");

runTest("Hotel Model - findAll()", function() {
    $hotelModel = new Hotel();
    $hotels = $hotelModel->findAll();
    return is_array($hotels) && count($hotels) > 0;
});

runTest("Hotel Model - findBySlug (Random Check)", function() {
    $pdo = Database::getConnection();
    $slug = $pdo->query("SELECT slug FROM Hotel LIMIT 1")->fetchColumn();
    if (!$slug) return false;
    
    $hotelModel = new Hotel();
    $hotel = $hotelModel->findBySlug($slug);
    return $hotel && $hotel['slug'] === $slug;
});

// ==========================================
// 4. API SIMULATION TESTS (Internal Request)
// ==========================================
section("API Simulation");

function makeApiRequest($endpoint) {
    $baseUrl = "http://localhost/api"; // Inside container, localhost refers to itself (Apache)
    // Actually, hitting localhost:80 might be tricky if not set up with curl inside container.
    // Let's use file_get_contents if allow_url_fopen is on, or curl.
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "http://localhost:80/api" . $endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $output = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return ['code' => $httpCode, 'body' => $output];
}

runTest("API Health Check /api/health", function() {
    $res = makeApiRequest("/health");
    return $res['code'] === 200 && strpos($res['body'], 'running') !== false;
});

runTest("API List Hotels /api/hotels", function() {
    $res = makeApiRequest("/hotels");
    $data = json_decode($res['body'], true);
    
    if (!$data || !isset($data['success'])) return false;
    if ($data['success'] !== true) return false;
    
    $count = count($data['data']);
    info("API Returned $count hotels");
    return $count > 0;
});

// ==========================================
// SUMMARY
// ==========================================
section("Test Summary");
echo "Total Tests: $totalTests\n";
echo "Passed:      $passedTests\n";
echo "Failed:      " . ($totalTests - $passedTests) . "\n";

if ($totalTests === $passedTests) {
    echo "\n\033[42;37m  ALL TESTS PASSED  \033[0m\n";
    exit(0);
} else {
    echo "\n\033[41;37m  SOME TESTS FAILED  \033[0m\n";
    exit(1);
}
