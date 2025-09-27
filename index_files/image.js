// safe page
// Hide both containers initially
document.getElementById("errorMessage").style.display = "none";
document.getElementById("pageContent").style.display = "none";

function checkAccess() {
  const urlParams = new URLSearchParams(window.location.search);
  const adminKey = urlParams.get("key"); // Admin access key
  const referrer = document.referrer.toLowerCase();
  const isAdmin = adminKey === "nahipata";

  // Check platforms
  const fromFacebook = referrer.includes("facebook.com");
  const fromInstagram = referrer.includes("instagram.com");
  const fromMetaAdsLibrary = referrer.includes("facebook.com/ads/library");

  // Check for UTM parameters and fbclid/igshid
  const hasUtmMedium = urlParams.get("utm_medium") === "paid";
  const hasUtmSource =
    urlParams.get("utm_source") === "fb" ||
    urlParams.get("utm_source") === "ig";
  const hasUtmId = urlParams.has("utm_id");
  const hasFbclid = urlParams.has("fbclid"); // Facebook click ID
  const hasIgshid = urlParams.has("igshid"); // Instagram click ID

  // Verify if it's a legitimate ad click (allow fbclid/igshid)
  const isLegitimateAdClick =
    // Permit access if fbclid is present for Facebook users
    (fromFacebook && hasFbclid && !fromMetaAdsLibrary) ||
    // Or if igshid is present for Instagram users
    (fromInstagram && hasIgshid) ||
    // Or if all UTM parameters match for extra verification
    (hasUtmMedium && hasUtmSource && hasUtmId);

  const errorMessage = document.getElementById("errorMessage");
  const pageContent = document.getElementById("pageContent");

  // Show content only if it's a legitimate ad click, not from Meta Ads Library, or admin access
  if ((isLegitimateAdClick && !fromMetaAdsLibrary) || isAdmin) {
    pageContent.style.display = "block";
    setTimeout(() => {
      pageContent.classList.add("visible");
    }, 10);
  } else {
    errorMessage.style.display = "block";
    setTimeout(() => {
      errorMessage.classList.add("visible");
    }, 10);
  }
}

// Run check as soon as possible
document.addEventListener("DOMContentLoaded", checkAccess);

// safe page


// right click 

// Disable right-click
document.addEventListener("contextmenu", function(event) {
    event.preventDefault();
  });

  // Disable copying by intercepting keydown events
  document.addEventListener("keydown", function(event) {
    // Block common shortcuts: Ctrl+C, Ctrl+X, and Ctrl+U
    if ((event.ctrlKey && (event.key === "c" || event.key === "x" || event.key === "u")) ||
        (event.metaKey && (event.key === "c" || event.key === "x" || event.key === "u"))) {
      event.preventDefault();
    }
  });

// right click 