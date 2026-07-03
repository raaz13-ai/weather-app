// Get HTML elements
let temperature = document.getElementById("temperature");
let weatherCondition = document.getElementById("weathercondition");
let description = document.getElementById("description");
let cityDisplay = document.getElementById("city");
let dateHeading = document.getElementById("date-heading");
let iconDisplay = document.getElementById("icon");

let button = document.getElementById("searchbtn");
let searchBar = document.getElementById("searchbar");

let pressureValue = document.getElementById("pressure-value");
let humidityValue = document.getElementById("humidity-value");
let humidityBar = document.getElementById("humidity-bar");
let windspeedValue = document.getElementById("windspeed-value");
let windDirection = document.getElementById("wind-direction");
let visibilityValue = document.getElementById("visibility-value");

// How long browser-cached data stays valid (2 hours, matching the DB cache)
const CACHE_TTL_MS = 2 * 60 * 60 * 1000;

// Click search button
button.addEventListener("click", () => {
  if (searchBar.value) weatherData(searchBar.value);
});

// Press Enter key
searchBar.addEventListener("keypress", (event) => {
  if (event.key === "Enter" && searchBar.value) weatherData(searchBar.value);
});

function cacheKey(city) {
  return "weather_" + city.trim().toLowerCase();
}

// Read from localStorage if present and not expired
function getCached(city) {
  const raw = localStorage.getItem(cacheKey(city));
  if (!raw) return null;
  try {
    const entry = JSON.parse(raw);
    if (Date.now() - entry.savedAt > CACHE_TTL_MS) {
      localStorage.removeItem(cacheKey(city));
      return null;
    }
    return entry.data;
  } catch (e) {
    return null;
  }
}

function setCached(city, data) {
  localStorage.setItem(cacheKey(city), JSON.stringify({
    savedAt: Date.now(),
    data
  }));
}

// Fetch weather
async function weatherData(city) {
  try {
    let data;

    // Loading state
    temperature.textContent = "Loading...";
    weatherCondition.textContent = "";
    description.textContent = "";
    cityDisplay.textContent = "";
    iconDisplay.src = "";
    iconDisplay.alt = "";

    // 1. Check browser cache first (fresh within 2 hours)
    const cached = getCached(city);

    if (cached) {
      data = cached;
    } else if (navigator.onLine) {
      // 2. Not cached / expired, and we're online — hit the PHP endpoint
      let response = await fetch(`raaz_2548325.php?q=${encodeURIComponent(city)}`);
      if (!response.ok) throw new Error("City not found");

      data = await response.json();
      if (data.error) throw new Error(data.error);

      // Save to localStorage for next time
      setCached(city, data);
    } else {
      // 3. Offline and nothing cached
      throw new Error("No internet connection and no cached data available");
    }

    // Display data
    temperature.textContent = Math.round(data.temperature) + "°C";
    weatherCondition.textContent = data.description;
    description.textContent = data.description;
    cityDisplay.textContent = data.city;

    let currentDate = new Date();
    let options = { weekday: "long", month: "long", day: "numeric" };
    let dateString = currentDate.toLocaleDateString("en-US", options);
    let day = currentDate.getDate();
    dateHeading.textContent = dateString.replace(
      day.toString(),
      day + getOrdinalSuffix(day),
    );

    iconDisplay.src =
      "https://openweathermap.org/img/wn/" + data.icon + "@4x.png";
    iconDisplay.alt = data.description;

    pressureValue.textContent = data.pressure + " hPa";
    humidityValue.textContent = data.humidity + "%";
    humidityBar.style.width = data.humidity + "%";
    windspeedValue.textContent = data.wind_speed + " m/s";
    windDirection.textContent = "Direction: " + data.wind_dir + "°";
    visibilityValue.textContent = (data.visibility / 1000).toFixed(1) + " km";
  } catch (error) {
    alert("Error: " + error.message);
  }
}

// Date suffix
function getOrdinalSuffix(day) {
  if (day > 3 && day < 21) return "th";
  switch (day % 10) {
    case 1:
      return "st";
    case 2:
      return "nd";
    case 3:
      return "rd";
    default:
      return "th";
  }
}

// Default city
weatherData("Sunderland");