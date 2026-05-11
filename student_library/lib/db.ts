// This is a mock database service
// In a real application, you would connect to a real database

export type User = {
    id: string
    student_id: string
    last_name: string
    first_name: string
    middle_initial: string
    course_id: number
    year_id: number
    gender_id: number
    role_id: number
  }
  
  export type Admin = {
    id: string
    username: string
    password: string // In a real app, this would be hashed
    role_id: number
  }
  
  export type Course = {
    course_id: number
    course_name: string
  }
  
  export type Year = {
    year_id: number
    year_name: string
  }
  
  export type Gender = {
    gender_id: number
    gender: string
  }
  
  export type Role = {
    role_id: number
    role_name: string
  }
  
  export type Login = {
    login_id: string
    user_id: string
    login_time: Date
  }
  
  export type Feedback = {
    feedback_id: string
    user_id: string
    feedback_text: string
    submitted_at: Date
  }
  
  // Mock data
  const courses: Course[] = [
    { course_id: 1, course_name: "BSIT" },
    { course_id: 2, course_name: "BSMB" },
    { course_id: 3, course_name: "BTLE" },
    { course_id: 4, course_name: "HE" },
  ]
  
  const years: Year[] = [
    { year_id: 1, year_name: "1st Year" },
    { year_id: 2, year_name: "2nd Year" },
    { year_id: 3, year_name: "3rd Year" },
    { year_id: 4, year_name: "4th Year" },
  ]
  
  const genders: Gender[] = [
    { gender_id: 1, gender: "Male" },
    { gender_id: 2, gender: "Female" },
  ]
  
  const roles: Role[] = [
    { role_id: 1, role_name: "admin" },
    { role_id: 2, role_name: "student" },
  ]
  
  // Mock database functions
  export const db = {
    // Users
    getUsers: async (): Promise<User[]> => {
      // In a real app, you would fetch from a database
      return []
    },
  
    getUserById: async (id: string): Promise<User | null> => {
      // In a real app, you would fetch from a database
      return null
    },
  
    createUser: async (user: Omit<User, "id">): Promise<User> => {
      // In a real app, you would insert into a database
      const newUser = { ...user, id: Math.random().toString(36).substring(2, 9) }
      return newUser as User
    },
  
    // Admins
    getAdminByUsername: async (username: string): Promise<Admin | null> => {
      // In a real app, you would fetch from a database
      if (username === "admin" || username === "admin@example.com") {
        return {
          id: "1",
          username: "admin",
          password: "admin123", // In a real app, this would be hashed
          role_id: 1,
        }
      }
      return null
    },
  
    // Courses
    getCourses: async (): Promise<Course[]> => {
      return courses
    },
  
    getCourseById: async (id: number): Promise<Course | null> => {
      return courses.find((course) => course.course_id === id) || null
    },
  
    // Years
    getYears: async (): Promise<Year[]> => {
      return years
    },
  
    // Genders
    getGenders: async (): Promise<Gender[]> => {
      return genders
    },
  
    // Logins
    createLogin: async (login: Omit<Login, "login_id">): Promise<Login> => {
      // In a real app, you would insert into a database
      const newLogin = { ...login, login_id: Math.random().toString(36).substring(2, 9) }
      return newLogin as Login
    },
  
    // Stats
    getStudentCountByCourse: async (): Promise<Record<string, number>> => {
      // In a real app, you would query the database
      return {
        BSIT: 120,
        BSMB: 85,
        BTLE: 65,
        HE: 45,
      }
    },
  
    getStudentCountByYearAndCourse: async (): Promise<Record<string, Record<string, number>>> => {
      // In a real app, you would query the database
      return {
        "1st Year": { BSIT: 35, BSMB: 25, BTLE: 20, HE: 15 },
        "2nd Year": { BSIT: 30, BSMB: 22, BTLE: 18, HE: 12 },
        "3rd Year": { BSIT: 28, BSMB: 20, BTLE: 15, HE: 10 },
        "4th Year": { BSIT: 27, BSMB: 18, BTLE: 12, HE: 8 },
      }
    },
  
    getMonthlyLogins: async (): Promise<{ name: string; logins: number }[]> => {
      // In a real app, you would query the database
      return [
        { name: "Jan", logins: 65 },
        { name: "Feb", logins: 75 },
        { name: "Mar", logins: 85 },
        { name: "Apr", logins: 90 },
        { name: "May", logins: 95 },
        { name: "Jun", logins: 70 },
        { name: "Jul", logins: 60 },
        { name: "Aug", logins: 80 },
        { name: "Sep", logins: 85 },
        { name: "Oct", logins: 90 },
        { name: "Nov", logins: 95 },
        { name: "Dec", logins: 85 },
      ]
    },
  
    // Reset and semester management
    resetAllData: async (): Promise<boolean> => {
      // In a real app, you would truncate tables or set flags
      return true
    },
  
    startNewSemester: async (semesterName: string): Promise<boolean> => {
      // In a real app, you would update a settings table
      return true
    },
  }
  
  export default db
  