<?php

use App\Controllers\Api\AuditLogController;
use App\Controllers\Api\AuthController;
use App\Controllers\Api\BookingController;
use App\Controllers\Api\CategoryController;
use App\Controllers\Api\CustomerController;
use App\Controllers\Api\DashboardController;
use App\Controllers\Api\NotificationController;
use App\Controllers\Api\RatingController;
use App\Controllers\Api\ReportController;
use App\Controllers\Api\RoomController;
use App\Controllers\Api\ServiceController;
use App\Controllers\Api\SettingsController;
use App\Controllers\Api\TherapistController;
use App\Controllers\Api\TherapistLeaveController;
use App\Controllers\Api\TherapistScheduleController;
use App\Controllers\Api\TransactionController;
use App\Controllers\Api\UserController;

// null = public, [] = authenticated, role list = restricted.
return [
    ['POST', 'api/auth/login', AuthController::class, 'login', null],
    ['GET', 'api/settings/recaptcha', SettingsController::class, 'recaptchaPublicKey', null],
    ['GET', 'api/rating/form/(:segment)', RatingController::class, 'publicForm', null],
    ['POST', 'api/rating/public-submit', RatingController::class, 'publicSubmit', null],
    ['POST', 'api/auth/logout', AuthController::class, 'logout', []],
    ['GET', 'api/auth/me', AuthController::class, 'me', []],
    ['PUT', 'api/auth/change-password', AuthController::class, 'changePassword', []],
    ['GET', 'api/users', UserController::class, 'index', ['owner']],
    ['POST', 'api/users', UserController::class, 'create', ['owner']],
    ['GET', 'api/users/(:num)', UserController::class, 'show', ['owner']],
    ['PUT', 'api/users/(:num)', UserController::class, 'update', ['owner']],
    ['DELETE', 'api/users/(:num)', UserController::class, 'delete', ['owner']],
    ['POST', 'api/users/(:num)/reset-password', UserController::class, 'resetPassword', ['owner']],
    ['GET', 'api/dashboard/summary', DashboardController::class, 'summary', ['owner']],
    ['GET', 'api/dashboard/revenue-chart/(:segment)', DashboardController::class, 'revenueChart', ['owner']],
    ['GET', 'api/dashboard/booking-stats', DashboardController::class, 'bookingStats', ['owner']],
    ['GET', 'api/dashboard/popular-services', DashboardController::class, 'popularServices', ['owner']],
    ['GET', 'api/reports/revenue', ReportController::class, 'revenue', ['owner']],
    ['GET', 'api/reports/transactions', ReportController::class, 'transactions', ['owner']],
    ['GET', 'api/reports/therapist-performance', ReportController::class, 'therapistPerformance', ['owner']],
    ['GET', 'api/reports/export/pdf/(:segment)', ReportController::class, 'exportPdf', ['owner']],
    ['GET', 'api/reports/export/excel/(:segment)', ReportController::class, 'exportExcel', ['owner']],
    ['GET', 'api/audit-logs', AuditLogController::class, 'index', ['owner']],
    ['GET', 'api/audit-logs/(:num)', AuditLogController::class, 'show', ['owner']],
    ['GET', 'api/settings', SettingsController::class, 'index', ['owner']],
    ['PUT', 'api/settings', SettingsController::class, 'save', ['owner']],
    ['GET', 'api/therapists', TherapistController::class, 'index', ['owner']],
    ['POST', 'api/therapists', TherapistController::class, 'create', ['owner']],
    ['GET', 'api/therapists/(:num)', TherapistController::class, 'show', ['owner']],
    ['PUT', 'api/therapists/(:num)', TherapistController::class, 'update', ['owner']],
    ['DELETE', 'api/therapists/(:num)', TherapistController::class, 'delete', ['owner']],
    ['GET', 'api/therapists/(:num)/schedule', TherapistController::class, 'schedule', ['owner']],
    ['GET', 'api/therapist-schedules', TherapistScheduleController::class, 'index', ['owner']],
    ['POST', 'api/therapist-schedules', TherapistScheduleController::class, 'create', ['owner']],
    ['PUT', 'api/therapist-schedules/(:num)', TherapistScheduleController::class, 'update', ['owner']],
    ['DELETE', 'api/therapist-schedules/(:num)', TherapistScheduleController::class, 'delete', ['owner']],
    ['GET', 'api/therapist-leaves', TherapistLeaveController::class, 'index', ['owner']],
    ['POST', 'api/therapist-leaves', TherapistLeaveController::class, 'create', ['owner']],
    ['PUT', 'api/therapist-leaves/(:num)', TherapistLeaveController::class, 'update', ['owner']],
    ['DELETE', 'api/therapist-leaves/(:num)', TherapistLeaveController::class, 'delete', ['owner']],
    ['GET', 'api/rooms', RoomController::class, 'index', ['owner']],
    ['POST', 'api/rooms', RoomController::class, 'create', ['owner']],
    ['GET', 'api/rooms/(:num)', RoomController::class, 'show', ['owner']],
    ['PUT', 'api/rooms/(:num)', RoomController::class, 'update', ['owner']],
    ['DELETE', 'api/rooms/(:num)', RoomController::class, 'delete', ['owner']],
    ['GET', 'api/categories', CategoryController::class, 'index', ['owner']],
    ['POST', 'api/categories', CategoryController::class, 'create', ['owner']],
    ['GET', 'api/categories/(:num)', CategoryController::class, 'show', ['owner']],
    ['PUT', 'api/categories/(:num)', CategoryController::class, 'update', ['owner']],
    ['DELETE', 'api/categories/(:num)', CategoryController::class, 'delete', ['owner']],
    ['GET', 'api/services', ServiceController::class, 'index', ['owner']],
    ['POST', 'api/services', ServiceController::class, 'create', ['owner']],
    ['GET', 'api/services/(:num)', ServiceController::class, 'show', ['owner']],
    ['PUT', 'api/services/(:num)', ServiceController::class, 'update', ['owner']],
    ['DELETE', 'api/services/(:num)', ServiceController::class, 'delete', ['owner']],
    ['GET', 'api/customers', CustomerController::class, 'index', ['owner', 'staff']],
    ['POST', 'api/customers', CustomerController::class, 'create', ['owner', 'staff']],
    ['GET', 'api/customers/(:num)', CustomerController::class, 'show', ['owner', 'staff']],
    ['PUT', 'api/customers/(:num)', CustomerController::class, 'update', ['owner', 'staff']],
    ['DELETE', 'api/customers/(:num)', CustomerController::class, 'delete', ['owner', 'staff']],
    ['GET', 'api/customers/(:num)/history', CustomerController::class, 'history', ['owner', 'staff']],
    ['GET', 'api/bookings', BookingController::class, 'index', ['owner', 'staff']],
    ['POST', 'api/bookings', BookingController::class, 'create', ['owner', 'staff']],
    ['PUT', 'api/bookings/(:num)', BookingController::class, 'update', ['owner', 'staff']],
    ['DELETE', 'api/bookings/(:num)', BookingController::class, 'delete', ['owner', 'staff']],
    ['POST', 'api/bookings/(:num)/checkin', BookingController::class, 'checkIn', ['owner', 'staff']],
    ['POST', 'api/bookings/(:num)/checkout', BookingController::class, 'checkOut', ['owner', 'staff']],
    ['PUT', 'api/bookings/(:num)/status', BookingController::class, 'updateStatus', ['owner', 'staff']],
    ['GET', 'api/transactions', TransactionController::class, 'index', ['owner', 'staff']],
    ['GET', 'api/transactions/(:num)', TransactionController::class, 'show', ['owner', 'staff']],
    ['PUT', 'api/transactions/(:num)', TransactionController::class, 'update', ['owner', 'staff']],
    ['DELETE', 'api/transactions/(:num)', TransactionController::class, 'delete', ['owner', 'staff']],
    ['POST', 'api/transactions/manual', TransactionController::class, 'manualCreate', ['owner', 'staff']],
    ['POST', 'api/transactions/from-booking', TransactionController::class, 'create', ['owner', 'staff']],
    ['GET', 'api/ratings', RatingController::class, 'index', ['owner', 'staff']],
    ['GET', 'api/ratings/(:num)', RatingController::class, 'show', ['owner', 'staff']],
    ['POST', 'api/ratings', RatingController::class, 'create', ['owner', 'staff']],
    ['GET', 'api/therapist/my-schedule', TherapistController::class, 'mySchedule', ['therapist']],
    ['GET', 'api/therapist/my-bookings', BookingController::class, 'myBookings', ['therapist']],
    ['GET', 'api/therapist/my-ratings', RatingController::class, 'myRatings', ['therapist']],
    ['GET', 'api/therapist/my-performance', TherapistController::class, 'myPerformance', ['therapist']],
    ['PUT', 'api/bookings/(:num)/treatment-status', BookingController::class, 'updateTreatmentStatus', ['therapist']],
    ['GET', 'api/bookings/(:num)', BookingController::class, 'show', ['owner', 'staff', 'therapist']],
    ['GET', 'api/notifications', NotificationController::class, 'index', ['owner', 'staff', 'therapist']],
    ['PUT', 'api/notifications/(:num)/read', NotificationController::class, 'markRead', ['owner', 'staff', 'therapist']],
    ['PUT', 'api/notifications/read-all', NotificationController::class, 'markAllRead', ['owner', 'staff', 'therapist']],
    ['GET', 'api/notifications/unread-count', NotificationController::class, 'unreadCount', ['owner', 'staff', 'therapist']],
    ['GET', 'api/services/list', ServiceController::class, 'list', []],
    ['GET', 'api/therapists/list', TherapistController::class, 'list', []],
    ['GET', 'api/rooms/list', RoomController::class, 'list', []],
];
