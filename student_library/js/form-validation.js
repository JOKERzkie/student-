document.addEventListener("DOMContentLoaded", () => {
    // Get the form
    const form = document.getElementById("studentLoginForm") || document.getElementById("updateProfileForm")
  
    if (form) {
      form.addEventListener("submit", (event) => {
        // Validate Student ID (alphanumeric)
        const studentIdField = document.getElementById("student_id")
        if (studentIdField && !studentIdField.disabled) {
          const studentId = studentIdField.value.trim()
          if (!/^[a-zA-Z0-9-]+$/.test(studentId)) {
            alert("Student ID should contain only letters, numbers, and hyphens.")
            event.preventDefault()
            return
          }
        }
  
        // Validate Names (letters, spaces, and some special characters)
        const nameFields = ["last_name", "first_name"]
        for (const fieldId of nameFields) {
          const field = document.getElementById(fieldId)
          if (field) {
            const name = field.value.trim()
            if (!/^[a-zA-Z\s\-'.]+$/.test(name)) {
              alert(
                `${fieldId.replace("_", " ")} should contain only letters, spaces, hyphens, apostrophes, and periods.`,
              )
              event.preventDefault()
              return
            }
          }
        }
  
        // Validate Middle Initial (single letter)
        const middleInitialField = document.getElementById("middle_initial")
        if (middleInitialField && middleInitialField.value.trim() !== "") {
          const middleInitial = middleInitialField.value.trim()
          if (!/^[a-zA-Z]$/.test(middleInitial)) {
            alert("Middle Initial should be a single letter.")
            event.preventDefault()
            return
          }
        }
  
        // Ensure course and year are selected
        const courseField = document.getElementById("course")
        if (courseField && courseField.value === "") {
          alert("Please select a course.")
          event.preventDefault()
          return
        }
  
        const yearField = document.getElementById("year")
        if (yearField && yearField.value === "") {
          alert("Please select a year level.")
          event.preventDefault()
          return
        }
  
        // Ensure gender is selected
        const genderFields = document.querySelectorAll('input[name="gender"]')
        if (genderFields.length > 0) {
          let genderSelected = false
          genderFields.forEach((field) => {
            if (field.checked) {
              genderSelected = true
            }
          })
  
          if (!genderSelected) {
            alert("Please select a gender.")
            event.preventDefault()
            return
          }
        }
      })
    }
  })
  