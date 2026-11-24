function toggleDetails() {
  const detailsSection = document.getElementById("details-section");
  const arrow = document.querySelector(".toggle-button .arrow");

  // Toggle visibility
  if (detailsSection.style.display === "none" || !detailsSection.style.display) {
    detailsSection.style.display = "block";
    arrow.style.transform = "rotate(180deg)"; // Arrow points up
  } else {
    detailsSection.style.display = "none";
    arrow.style.transform = "rotate(0deg)"; // Arrow points down
  }
}
