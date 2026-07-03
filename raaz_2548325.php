<?php
header("Content-Type: application/json; charset=UTF-8");

// ============================================================
// LOCAL (XAMPP) credentials — active while testing on your PC.
// ============================================================
$serverName = "localhost";
$userName   = "root";
$password   = "";
$dbName     = "weather_app";

// ============================================================
// When you're ready to upload to InfinityFree for submission,
// comment out the block above and uncomment the block below:
// ============================================================
// $serverName = "sql307.infinityfree.com";
// $userName   = "if0_40931590";
// $password   = "5LCU9SInjTfca0P";
// $dbName     = "if0_40931590_weather";

$conn = mysqli_connect($serverName, $userName, $password, $dbName);
if (!$conn) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed: " . mysqli_connect_error()]);
    exit;
}

// Get + sanitize city
$city = isset($_GET['q']) ? trim($_GET['q']) : "Sunderland";
$city = mysqli_real_escape_string($conn, $city);

if ($city === "") {
    echo json_encode(["error" => "No city provided"]);
    mysqli_close($conn);
    exit;
}

// ---- PHP PART 2: check MySQL cache first (valid for 2 hours) ----
$query  = "SELECT * FROM weather_cache
           WHERE city = '$city'
           AND fetched_at >= NOW() - INTERVAL 2 HOUR";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);

    echo json_encode([
        "city"        => $row['city'],
        "temperature" => $row['temperature'],
        "temp_min"    => $row['temp_min'],
        "temp_max"    => $row['temp_max'],
        "humidity"    => $row['humidity'],
        "pressure"    => $row['pressure'],
        "wind_speed"  => $row['wind_speed'],
        "wind_dir"    => $row['wind_dir'],
        "description" => $row['description'],
        "icon"        => $row['icon'],
        "visibility"  => $row['visibility'],
        "source"      => "cache"
    ]);

    mysqli_close($conn);
    exit;
}

// ---- PHP PART 1: not cached (or expired) — pull fresh data from OpenWeatherMap ----
$apiKey = "e0946dff7a4f7a109dc8e29f4f51695e";
$url    = "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode($city)
          . "&units=metric&appid=" . $apiKey;

$context  = stream_context_create(["ssl" => ["verify_peer" => false, "verify_peer_name" => false]]);
$response = @file_get_contents($url, false, $context);

if ($response === false) {
    echo json_encode(["error" => "Failed to reach OpenWeatherMap"]);
    mysqli_close($conn);
    exit;
}

$apiData = json_decode($response, true);

if (!$apiData || !isset($apiData['cod']) || $apiData['cod'] != 200) {
    echo json_encode(["error" => "City not found"]);
    mysqli_close($conn);
    exit;
}

$temperature = $apiData['main']['temp'];
$temp_min    = $apiData['main']['temp_min'];
$temp_max    = $apiData['main']['temp_max'];
$humidity    = $apiData['main']['humidity'];
$pressure    = $apiData['main']['pressure'];
$feels_like  = $apiData['main']['feels_like'];
$sea_level   = $apiData['main']['sea_level']  ?? null;
$ground_lvl  = $apiData['main']['grnd_level'] ?? null;
$wind_speed  = $apiData['wind']['speed']      ?? 0;
$wind_dir    = $apiData['wind']['deg']        ?? 0;
$description = mysqli_real_escape_string($conn, $apiData['weather'][0]['description']);
$icon        = mysqli_real_escape_string($conn, $apiData['weather'][0]['icon']);
$visibility  = $apiData['visibility'] ?? 10000;

// Insert or update the cache row for this city
$check = mysqli_query($conn, "SELECT id FROM weather_cache WHERE city = '$city'");

if ($check && mysqli_num_rows($check) > 0) {
    mysqli_query($conn, "UPDATE weather_cache SET
        description='$description', temperature='$temperature', temp_min='$temp_min',
        temp_max='$temp_max', feels_like='$feels_like', pressure='$pressure',
        humidity='$humidity', sea_level='" . ($sea_level ?? 'NULL') . "',
        ground_level='" . ($ground_lvl ?? 'NULL') . "', wind_speed='$wind_speed',
        wind_dir='$wind_dir', visibility='$visibility', icon='$icon',
        source='api', fetched_at=NOW()
        WHERE city='$city'");
} else {
    mysqli_query($conn, "INSERT INTO weather_cache
        (city, description, temperature, temp_min, temp_max, feels_like, pressure,
         humidity, sea_level, ground_level, wind_speed, wind_dir, visibility, icon, source, fetched_at)
        VALUES
        ('$city', '$description', '$temperature', '$temp_min', '$temp_max', '$feels_like',
         '$pressure', '$humidity', " . ($sea_level ?? 'NULL') . ", " . ($ground_lvl ?? 'NULL') . ",
         '$wind_speed', '$wind_dir', '$visibility', '$icon', 'api', NOW())");
}

echo json_encode([
    "city"        => $apiData['name'],
    "temperature" => $temperature,
    "temp_min"    => $temp_min,
    "temp_max"    => $temp_max,
    "humidity"    => $humidity,
    "pressure"    => $pressure,
    "wind_speed"  => $wind_speed,
    "wind_dir"    => $wind_dir,
    "description" => $apiData['weather'][0]['description'],
    "icon"        => $icon,
    "visibility"  => $visibility,
    "source"      => "api"
]);

mysqli_close($conn);
?>