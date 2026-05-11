// Animation for the welcome page background
document.addEventListener("DOMContentLoaded", () => {
  const backgroundAnimation = document.querySelector(".background-animation")

  if (backgroundAnimation) {
    // Create animated elements
    for (let i = 0; i < 10; i++) {
      const element = document.createElement("div")
      element.classList.add("animated-element")

      // Random positioning and size
      element.style.left = `${Math.random() * 100}%`
      element.style.top = `${Math.random() * 100}%`
      element.style.width = `${Math.random() * 100 + 50}px`
      element.style.height = `${Math.random() * 100 + 50}px`

      // Random animation delay
      element.style.animationDelay = `${Math.random() * 5}s`

      backgroundAnimation.appendChild(element)
    }
  }
})
