# 🌊 Flood Relief Management System

## 📌 Overview
The Flood Relief Management System is a web-based application designed to assist in managing and processing relief requests during flood disasters. It allows affected individuals to submit requests and enables administrators to manage and respond efficiently.

---

## 🎯 Features

### 👤 Affected Person
- User Registration & Login
- Submit Relief Requests
- View Request Status

### 🛠️ Admin
- Admin Login
- View All Requests
- Update Request Status
- Manage Users
- Generate Reports

---

## 🧱 System Architecture

- Frontend: HTML, CSS, JavaScript
- Backend: PHP
- Database: MySQL

---

## 🗄️ Database Structure

### Tables:
1. **Admin**
   - adminId (PK)
   - fullName
   - email
   - password

2. **AffectedPerson**
   - personId (PK)
   - fullName
   - email
   - password

3. **ReliefRequest**
   - requestId (PK)
   - personId (FK)
   - reliefType
   - district
   - divisionalSecretariat
   - gnDivision
   - contact details
   - floodSeverityLevel
   - requestStatus

---

## 🔐 Security Features

- Password hashing
- Session-based authentication
- Protected routes for admin

---

## 🔄 System Workflow

1. User registers and logs in
2. Submits a relief request
3. Request stored in database
4. Admin reviews request
5. Admin updates status

---

## ⚙️ Installation Guide

1. Import the database:
   - Open MySQL
   - Run `database.sql`

2. Setup server:
   - Use XAMPP / WAMP
   - Place project in `htdocs`

3. Run project:
   - Open browser
   - Go to: `http://localhost/flood-relief-management-system`

---

## 👨‍💻 Technologies Used

- HTML5
- CSS3
- JavaScript
- PHP
- MySQL

---

## 🚀 Future Enhancements

- Real-time flood alerts
- Mobile application
- Notification system (SMS/Email)

---

## 📌 Conclusion

This system improves disaster response efficiency by digitizing relief request management and providing a structured workflow for both affected individuals and administrators.
