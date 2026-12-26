# EstateFlow: Rental Management System

## Group members

- Anab Omar Mohamed
- Hafsa Aweys Mohamed
- Aisha Hassan Hersi

## What it does

EstateFlow is a website for renting homes in Somalia, starting with Mogadishu. Landlords list their homes, tenants search for a home and ask to rent it, and admins manage the whole system.

| Role | What they can do |
|---|---|
| Visitor | Search homes by city, district, type, rent and bedrooms, and create an account |
| Tenant | Send rental requests, accept a lease, and see their current and past rentals |
| Landlord | Add, edit and delete homes, approve or reject requests, and follow active rentals |
| Admin | Manage users, homes, requests and rentals, and view reports |

## Technology stack

| Part | Technology |
|---|---|
| Frontend | HTML, CSS, jQuery (AJAX) |
| Backend | PHP, REST API (JSON) |
| Database | MySQL |
| Local server | XAMPP (Apache and MySQL) |

## How it works

1. A landlord creates an account and adds a home with photos, the monthly rent and the location.
2. A tenant creates an account, searches for a home and sends a rental request.
3. The landlord gets a notification, then approves or rejects the request.
4. If the request is approved, the tenant reviews the lease and accepts it.
5. The system saves the rental and marks the home as occupied, so nobody else can request it.
6. The tenant and the landlord can follow the rental in their own dashboards, and the admin can see everything.
