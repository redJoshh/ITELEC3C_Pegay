# Admin Panel Frontend

React Vite application for the admin panel with Bootstrap styling.

## Setup Instructions

1. Install dependencies:
```bash
npm install
```

2. Run development server:
```bash
npm run dev
```

3. Build for production:
```bash
npm run build
```

## Project Structure

```
frontend/
├── src/
│   ├── admin/
│   │   ├── components/
│   │   │   ├── Sidebar.jsx         # Navigation sidebar
│   │   │   ├── StatsCard.jsx       # Reusable statistics card
│   │   │   └── SearchBar.jsx       # Search input component
│   │   ├── Login.jsx               # Admin login page
│   │   ├── OTPVerification.jsx     # OTP verification page
│   │   ├── Dashboard.jsx           # Main dashboard
│   │   ├── CharityMgmt.jsx         # Charity management
│   │   ├── VendorMgmt.jsx          # Vendor management
│   │   └── UserMgmt.jsx            # User management
│   ├── App.jsx                     # Main app with routing
│   └── main.jsx                    # Entry point
```

## Routes

- `/admin/login` - Login page
- `/admin/otp` - OTP verification
- `/admin/dashboard` - Dashboard with charts and stats
- `/admin/charity` - Charity management
- `/admin/vendor` - Vendor management
- `/admin/user` - User management

## Customization

### Logo
Replace the logo placeholder in:
- Login page: `/path/to/logo.png`
- OTP page: `/path/to/logo.png`
- Sidebar: `/path/to/logo.png`

### Background Image
Replace cafeteria background in:
- Login page: `/path/to/cafeteria-background.jpg`
- OTP page: `/path/to/cafeteria-background.jpg`

Place your images in the `public` folder and update the paths accordingly.

### Charts
The Dashboard currently has placeholder charts. To add real charts:
1. Install a chart library: `npm install chart.js react-chartjs-2` or `npm install apexcharts react-apexcharts`
2. Update the chart sections in `Dashboard.jsx`

## Features

- ✅ Nunito font family
- ✅ Bootstrap integration
- ✅ Responsive design
- ✅ Reusable components
- ✅ React Router navigation
- ✅ Mock data for tables
- ✅ SVG icons (no emojis)
- ✅ Color scheme matching designs

## Color Scheme

- Primary Green: `#67B044`
- Orange: `#FFA726`
- Red: `#FF6B6B`
- Background: `#f5f5f5`
