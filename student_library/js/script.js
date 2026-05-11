// Add fade-in animation to elements
document.addEventListener("DOMContentLoaded", () => {
    const elements = document.querySelectorAll(".homepage h1, .about-section, .admin-login, .student-login-button")
  
    elements.forEach((element, index) => {
      setTimeout(() => {
        element.style.opacity = "1"
        element.style.transform = "translateY(0)"
      }, 200 * index)
    })
  })
  
  // Add initial styles for animation
  document.addEventListener("DOMContentLoaded", () => {
    const style = document.createElement("style")
    style.textContent = `
          .homepage h1, .about-section, .admin-login, .student-login-button {
              opacity: 0;
              transform: translateY(20px);
              transition: opacity 0.5s ease, transform 0.5s ease;
          }
      `
    document.head.appendChild(style)
  })
  