<?php

use App\Http\Controllers\ActionLogsController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AppointmentConfirmationController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentReportsController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceReopeningController;
use App\Http\Controllers\ClinicalEvaluationController;
use App\Http\Controllers\ClinicController;
use App\Http\Controllers\ClinicManagementController;
use App\Http\Controllers\ClinicReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientsReportController;
use App\Http\Controllers\PeriodsController;
use App\Http\Controllers\PrePatientController;
use App\Http\Controllers\ProceduresController;
use App\Http\Controllers\ProfessorDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceptionistDashboardController;
use App\Http\Controllers\ScheduleEnrollmentController;
use App\Http\Controllers\ScheduleSlotController;
use App\Http\Controllers\SpecialtiesController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentsController;
use App\Http\Controllers\StudentsPerformanceReportController;
use App\Http\Controllers\StudentsReportController;
use App\Http\Controllers\UserInviteController;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/forgot-password', function () {
    return Inertia::render('auth/ForgotPassword', [
        'status' => session('status'),
    ]);
})->name('password.request');

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::prefix('invite')->group(function () {
    Route::get('/{token}', [UserInviteController::class, 'show'])->name('invite.show');
    Route::patch('/{token}', [UserInviteController::class, 'updateStudent'])->name('invite.updateStudent');
    Route::post('/{token}', [UserInviteController::class, 'store'])->name('invite.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('initialPage', function () {
        return Inertia::render('InitialPage');
    })->name('initialPage');

    Route::get('/my-profile', [ProfileController::class, 'redirect'])->name('profile.redirect');

    Route::prefix('dashboard')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/admin/data', [AdminDashboardController::class, 'admin'])->name('admin.data')->middleware('role:admin');
        Route::get('/admin/appointments', [AdminDashboardController::class, 'appointments'])->name('dashboard.admin.appointments')->middleware('role:admin');
        Route::get('/admin/students', [AdminDashboardController::class, 'students'])->name('dashboard.admin.students')->middleware('role:admin');
        Route::get('/admin/patients', [AdminDashboardController::class, 'patients'])->name('dashboard.admin.patients')->middleware('role:admin');
        Route::get('/receptionist/data', [ReceptionistDashboardController::class, 'receptionist'])->name('receptionist.data')->middleware('role:receptionist');
        Route::get('/receptionist/appointments', [ReceptionistDashboardController::class, 'receptionistAppointments'])->name('dashboard.receptionist.appointments')->middleware('role:receptionist');
        Route::patch('/receptionist/appointments/{appointment}/status', [ReceptionistDashboardController::class, 'updateAppointmentStatus'])->name('dashboard.receptionist.appointments.status')->middleware('role:receptionist');
        Route::get('/receptionist/students', [ReceptionistDashboardController::class, 'receptionistStudents'])->name('dashboard.receptionist.students')->middleware('role:receptionist');
        Route::get('/student/data', [StudentDashboardController::class, 'student'])->name('dashboard.student.data')->middleware('role:student');
        Route::get('/student/appointments', [StudentDashboardController::class, 'appointments'])->name('dashboard.student.appointments')->middleware('role:student');
        Route::get('/student/patients', [StudentDashboardController::class, 'patients'])->name('dashboard.student.patients')->middleware('role:student');
        Route::get('/professor/data', [ProfessorDashboardController::class, 'professor'])->name('dashboard.professor.data')->middleware('role:professor');
        Route::get('/professor/sessions/{slot}/appointments', [ProfessorDashboardController::class, 'appointments'])->name('dashboard.professor.session.appointments')->middleware('role:professor');
        Route::get('/professor/upcoming-sessions', [ProfessorDashboardController::class, 'upcomingSessions'])->name('dashboard.professor.upcoming-sessions')->middleware('role:professor');
    });

    Route::prefix('schedules')->group(function () {
        Route::post('open', [ScheduleSlotController::class, 'storeOpenSchedule'])->name('schedules.open.store')->middleware('permission:open-schedule.open');
        Route::get('open-schedule', [ScheduleSlotController::class, 'openSchedule'])->name('schedules.openSchedule')->middleware('permission:open-schedule.open');
        Route::get('open-clinics', [ScheduleSlotController::class, 'openClinicsManagement'])->name('schedules.openClinics')->middleware('permission:open-schedule-management.view');
        Route::get('/open-clinics/table', [ScheduleSlotController::class, 'openClinicsTable'])->name('schedules.openClinics.table')->middleware('permission:open-schedule-management.view');
        Route::get('open-clinics/{clinic}', [ScheduleSlotController::class, 'clinicOpenSchedules'])->name('schedules.openClinics.show')->middleware('permission:open-schedule-management.view');
        Route::post('open-clinics/{clinic}', [ScheduleSlotController::class, 'storeOpenClinicDay'])->name('schedules.openClinics.storeDay')->middleware('permission:open-schedule-management.createSlot');
        Route::patch('slots/{slot}', [ScheduleSlotController::class, 'updateSlot'])->name('schedules.slots.update')->middleware('permission:open-schedule-management.updateSlot');
        Route::put('multiple-slots', [ScheduleSlotController::class, 'updateMultipleSlots'])->name('schedules.slots.multiple.update')->middleware('permission:open-schedule-management.updateSlot');
        Route::delete('slots/{slot}', [ScheduleSlotController::class, 'destroySlot'])->name('schedules.slots.destroy')->middleware('permission:open-schedule-management.deleteSlot');
        Route::delete('multiple-slots', [ScheduleSlotController::class, 'destroyMultipleSlots'])->name('schedules.slots.multiple.destroy')->middleware('permission:open-schedule-management.deleteSlot');
    });

    Route::prefix('schedule-enrollment')->group(function () {
        Route::get('open-clinics', [ScheduleEnrollmentController::class, 'openClinicsSchedullesEnrollmentManagement'])->name('schedules.enrollment.openClinics')->middleware('permission:open-schedule-management-student.view');
        Route::get('open-clinics/table', [ScheduleEnrollmentController::class, 'openClinicsSchedullesEnrollmentTable'])->name('schedules.enrollment.openClinics.table')->middleware('permission:open-schedule-management-student.view');
        Route::get('open-clinic/{clinic}', [ScheduleEnrollmentController::class, 'clinicOpenSchedulesEnrollment'])->name('schedules.enrollment.openClinic.show')->middleware('permission:open-schedule-management-student.view');
        Route::get('open-clinic/{clinic}/table', [ScheduleEnrollmentController::class, 'clinicOpenSchedulesEnrollmentTable'])->name('schedules.enrollment.openClinic.table')->middleware('permission:open-schedule-management-student.view');
        Route::patch('slots/{slot}', [ScheduleEnrollmentController::class, 'updateSlot'])->name('schedules.enrollment.slots.update')->middleware('permission:open-schedule-management.updateSlot');
        Route::post('multiple-slots', [ScheduleEnrollmentController::class, 'enrollMultipleSlots'])->name('schedules.enrollment.slots.enrollment.multiple')->middleware('permission:open-schedule-management-student.enroll');
        Route::delete('slots/{slot}', [ScheduleEnrollmentController::class, 'destroySlot'])->name('schedules.enrollment.slots.destroy')->middleware('permission:open-schedule-management.deleteSlot');
        Route::delete('multiple-slots', [ScheduleEnrollmentController::class, 'destroyMultipleSlots'])->name('schedules.enrollment.slots.multiple.destroy')->middleware('permission:open-schedule-management.deleteSlot');
        Route::post('enroll', [ScheduleEnrollmentController::class, 'store'])->name('schedules.enrollment.store')->middleware('permission:open-schedule-management.enrollStudent');
        Route::post('student-enroll', [ScheduleEnrollmentController::class, 'enrollSlot'])->name('schedules.enrollment.enrollSlot')->middleware('permission:open-schedule-management-student.enroll');
        Route::get('slots/{slot}/students', [ScheduleEnrollmentController::class, 'slotStudents'])->name('schedules.enrollment.slots.students')->middleware('permission:open-schedule-management.enrollStudent');
        Route::delete('slots/{slot}/students/{student}', [ScheduleEnrollmentController::class, 'removeStudentFromSlot'])->name('schedules.enrollment.slots.students.destroy')->middleware('permission:open-schedule-management.enrollStudent');
    });

    Route::prefix('reports/appointments')
        ->name('reports.appointments.')
        ->middleware('permission:appointments-reports.view')
        ->group(function () {
            Route::get('/', [AppointmentReportsController::class, 'index'])->name('index');
            Route::get('/data', [AppointmentReportsController::class, 'data'])->name('reports.appointments.data');
            Route::get('/export-excel', [AppointmentReportsController::class, 'exportExcel'])->name('reports.appointments.exportExcel');
        });

    Route::prefix('reports/students')
        ->middleware('permission:students-reports.view')
        ->group(function () {
            Route::get('/', [StudentsReportController::class, 'index'])->name('reports.students.index');
            Route::get('/data', [StudentsReportController::class, 'data'])->name('reports.students.data');
            Route::get('/export', [StudentsReportController::class, 'exportExcel'])->name('reports.students.export');
        });

    Route::prefix('reports/patients')
        ->middleware('permission:patients-reports.view')
        ->group(function () {
            Route::get('/', [PatientsReportController::class, 'index'])->name('reports.patients.index');
            Route::get('/data', [PatientsReportController::class, 'data'])->name('reports.patients.data');
            Route::get('/export', [PatientsReportController::class, 'exportExcel'])->name('reports.patients.export');
        });

    Route::prefix('reports/clinics')
        ->middleware('permission:clinics-reports.view')
        ->group(function () {
            Route::get('/', [ClinicReportController::class, 'index'])->name('reports.clinics.index');
            Route::get('/data', [ClinicReportController::class, 'data'])->name('reports.clinics.data');
            Route::get('/export', [ClinicReportController::class, 'exportExcel'])->name('reports.clinics.export');
        });

    Route::prefix('reports/students-performance')
        ->middleware('permission:students-performance-reports.view')
        ->group(function () {
            Route::get('/', [StudentsPerformanceReportController::class, 'index'])->name('reports.students.performance.index');
            Route::get('/data', [StudentsPerformanceReportController::class, 'data'])->name('reports.students.performance.data');
            Route::get('/export', [StudentsPerformanceReportController::class, 'exportExcel'])->name('reports.students.performance.export');
        });

    Route::prefix('specialties')->group(function () {
        Route::get('/', [SpecialtiesController::class, 'index'])->name('specialties.index')->middleware('permission:specialties.view');
        Route::get('/table', [SpecialtiesController::class, 'table'])->name('specialties.table')->middleware('permission:specialties.view');
        Route::get('/options', [SpecialtiesController::class, 'options'])->name('specialties.options');
        Route::post('/', [SpecialtiesController::class, 'store'])->name('specialties.store')->middleware('permission:specialties.create');
        Route::put('/{specialty}', [SpecialtiesController::class, 'update'])->name('specialties.update')->middleware('permission:specialties.update');
        Route::delete('/{specialty}', [SpecialtiesController::class, 'destroy'])->name('specialties.destroy')->middleware('permission:specialties.delete');
    });

    Route::prefix('periods')->group(function () {
        Route::get('/', [PeriodsController::class, 'index'])->name('periods.index')->middleware('permission:periods.view');
        Route::get('/table', [PeriodsController::class, 'table'])->name('periods.table')->middleware('permission:periods.view');
        Route::post('/', [PeriodsController::class, 'store'])->name('periods.store')->middleware('permission:periods.create');
        Route::put('/{period}', [PeriodsController::class, 'update'])->name('periods.update')->middleware('permission:periods.update');
        Route::delete('/{period}', [PeriodsController::class, 'destroy'])->name('periods.destroy')->middleware('permission:periods.delete');
        Route::get('/options', [PeriodsController::class, 'options'])->name('periods.options');
    });

    Route::prefix('clinics')->group(function () {
        Route::get('/', [ClinicController::class, 'index'])->name('clinics.index')->middleware('permission:clinics.view');
        Route::get('/table', [ClinicController::class, 'table'])->name('clinics.table')->middleware('permission:clinics.view');
        Route::post('/', [ClinicController::class, 'store'])->name('clinics.store')->middleware('permission:clinics.create');
        Route::put('/{clinic}', [ClinicController::class, 'update'])->name('clinics.update')->middleware('permission:clinics.update');
        Route::patch('/{clinic}/deactivate', [ClinicController::class, 'deactivate'])->name('clinics.deactivate')->middleware('permission:clinics.deactivate');
        Route::patch('/{clinic}/activate', [ClinicController::class, 'activate'])->name('clinics.activate')->middleware('permission:clinics.activate');
        Route::delete('/{clinic}', [ClinicController::class, 'destroy'])->name('clinics.destroy')->middleware('permission:clinics.delete');
        Route::get('/options', [ClinicController::class, 'getClinics'])->name('clinics.getClinics');
    });

    Route::prefix('procedures')->group(function () {
        Route::get('/', [ProceduresController::class, 'index'])->name('procedures.index')->middleware('permission:procedures.view');
        Route::get('/table', [ProceduresController::class, 'table'])->name('procedures.table')->middleware('permission:procedures.view');
        Route::post('/', [ProceduresController::class, 'store'])->name('procedures.store')->middleware('permission:procedures.create');
        Route::put('/{procedure}', [ProceduresController::class, 'update'])->name('procedures.update')->middleware('permission:procedures.update');
        Route::delete('/{procedure}', [ProceduresController::class, 'destroy'])->name('procedures.destroy')->middleware('permission:procedures.delete');
        Route::get('/list', [ProceduresController::class, 'list'])->name('procedures.list');
    });

    Route::prefix('students')->group(function () {
        Route::patch('/{student}/academic-data', [StudentsController::class, 'updateAcademicData'])->name('students.update.academic-data')->middleware('permission:students.personal-page.updateHeaderData');
        Route::patch('/bulk-period', [StudentsController::class, 'bulkChangePeriod'])->name('students.bulk-period')->middleware('permission:students.bulkChangePeriod');
        Route::get('/{student}/clinics', [StudentsController::class, 'availableClinics'])->name('students.availableClinics')->middleware('permission:students.personal-page.viewSchedule')->withTrashed();
        Route::get('/{student}/schedule', [StudentsController::class, 'schedule'])->name('students.schedule')->middleware('permission:students.personal-page.viewSchedule')->withTrashed();
        Route::patch('/{student}', [StudentsController::class, 'update'])->name('students.update')->middleware('permission:students.personal-page.updatePersonalData');
        Route::get('/', [StudentsController::class, 'index'])->name('students.index')->middleware('permission:students.view');
        Route::get('/table', [StudentsController::class, 'table'])->name('students.table')->middleware('permission:students.view');
        Route::post('/', [StudentsController::class, 'store'])->name('students.store')->middleware('permission:students.create');
        Route::post('/resend-invite/{student}', [StudentsController::class, 'resendInvite'])->name('students.invite')->middleware('permission:students.invite');
        Route::get('/options', [StudentsController::class, 'options'])->name('students.options')->middleware('permission:open-schedule-management.enrollStudent');
        Route::get('/{student}', [StudentsController::class, 'show'])->name('students.show')->middleware('permission:students.personal-page.view')->withTrashed();
        Route::delete('/{student}', [StudentsController::class, 'destroy'])->name('students.destroy')->middleware('permission:students.delete');
        Route::delete('/deactivate/{student}', [StudentsController::class, 'deactivate'])->name('students.deactivate')->middleware('permission:students.deactivate');
        Route::delete('/activate/{student}', [StudentsController::class, 'activate'])->name('students.activate')->middleware('permission:students.activate');
        Route::get('/{student}/patients', [StudentsController::class, 'patients'])->name('students.patients')->middleware('permission:students.personal-page.viewSchedule')->withTrashed();
        Route::get('/{student}/appointments', [StudentsController::class, 'appointments'])->name('students.appointments')->middleware('permission:students.personal-page.view')->withTrashed();
        Route::get('/{student}/clinic-attendance', [StudentsController::class, 'clinicAttendance'])->name('students.clinicAttendance')->middleware('permission:students.personal-page.view')->withTrashed();
    });

    Route::prefix('student-calendar')->group(function () {
        Route::get('/{student}/appointments', [AppointmentController::class, 'listByStudent'])->name('student-calendar.listByStudent')->middleware('permission:students.personal-page.viewSchedule');
        Route::patch('/{appointment}/time', [AppointmentController::class, 'updateTime'])->name('student-calendar.updateTime')->middleware('permission:students.personal-page.updateSchedule');
        Route::put('/{appointment}', [AppointmentController::class, 'updateAppointment'])->name('student-calendar.updateAppointment')->middleware('permission:students.personal-page.updateSchedule');
        Route::post('/{student}', [AppointmentController::class, 'store'])->name('student-calendar.store')->middleware('permission:students.personal-page.updateSchedule');
    });

    Route::prefix('patient-calendar')->group(function () {
        Route::get('/{patient}/available-days', [AppointmentController::class, 'availableDays'])->name('patient-calendar.availableDays')->middleware('permission:patients.personal-page.manageAppointments');
        Route::get('/{patient}/available-times', [AppointmentController::class, 'availableTimes'])->name('student-calendar.availableTimes')->middleware('permission:patients.personal-page.manageAppointments');
        Route::post('/{patient}', [AppointmentController::class, 'storePatientCalendar'])->name('patient-calendar.store')->middleware('permission:patients.personal-page.manageAppointments');
        Route::put('/{patient}/{appointment}', [AppointmentController::class, 'updatePatientCalendar'])->name('patient-calendar.update')->middleware('permission:patients.personal-page.manageAppointments');
        Route::patch('/{patient}/{appointment}/time', [AppointmentController::class, 'updatePatientCalendarTime'])->name('patient-calendar.updateTime')->middleware('permission:patients.personal-page.manageAppointments');
    });

    Route::prefix('patients')->group(function () {
        Route::get('/', [PatientController::class, 'index'])->name('patients.index')->middleware('permission:patients.view');
        Route::get('/table', [PatientController::class, 'table'])->name('patients.table')->middleware('permission:patients.view');
        Route::post('/import', [PatientController::class, 'import'])->name('patients.import')->middleware('permission:patients.import');
        Route::get('/import/template', [PatientController::class, 'importTemplate'])->name('patients.import.template')->middleware('permission:patients.import');
        Route::get('/imports/{import}', [PatientController::class, 'importStatus'])->name('patients.import.status')->middleware('permission:patients.import');
        Route::get('/{patient}', [PatientController::class, 'show'])->name('patients.show')->whereNumber('patient');
        Route::post('/', [PatientController::class, 'store'])->name('patients.store')->middleware('permission:patients.create');
        Route::patch('/{patient}', [PatientController::class, 'update'])->name('patients.update')->middleware('permission:patients.update');
        Route::patch('/{patient}/student-data', [PatientController::class, 'updateStudentData'])->name('patients.update.student-data')->middleware('permission:patients.personal-page.updatePersonalData');
        Route::delete('/deactivate/{patient}', [PatientController::class, 'deactivate'])->name('patients.deactivate')->middleware('permission:patients.deactivate');
        Route::delete('/activate/{patient}', [PatientController::class, 'activate'])->name('patients.activate')->middleware('permission:patients.activate');
        Route::delete('/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy')->middleware('permission:patients.delete');
        Route::get('/{patient}/clinics/table', [PatientController::class, 'clinicsTable'])->name('patients.clinics.clinicsTable')->middleware('permission:patients.personal-page.view');
        Route::delete('/{patient}/clinics/{clinic}/remove-enrollment', [PatientController::class, 'removeEnrollment'])->name('patients.clinics.remove-enrollment')->middleware('permission:patients.personal-page.removeEnrollmentClinic');
        Route::post('/clinics/{clinic}/enroll', [PatientController::class, 'enrollClinic'])->name('patients.clinics.enrollClinic')->middleware('permission:patients.personal-page.enrollClinic');
        Route::post('/clinics/{clinic}/waiting-list', [PatientController::class, 'addToWaitingList'])->name('patients.clinics.addToWaitingList')->middleware('permission:patients.personal-page.addPatientToWaitingList');
        Route::get('/{patient}/available-clinics', [PatientController::class, 'availableClinics'])->name('patients.clinics.availableClinics')->middleware('permission:patients.personal-page.addPatientToWaitingList');
        Route::get('/{patient}/schedules', [PatientController::class, 'schedules'])->name('patients.schedules')->middleware('permission:patients.personal-page.viewAppointments');
        Route::get('/{patient}/evaluations', [ClinicalEvaluationController::class, 'index'])->name('patients.evaluations.index')->middleware('permission:patients.personal-page.viewEvaluations')->whereNumber('patient');
        Route::post('/{patient}/evaluations', [ClinicalEvaluationController::class, 'store'])->name('patients.evaluations.store')->middleware('permission:patients.personal-page.manageEvaluations')->whereNumber('patient');
        Route::put('/{patient}/evaluations/{evaluation}', [ClinicalEvaluationController::class, 'update'])->name('patients.evaluations.update')->middleware('permission:patients.personal-page.manageEvaluations')->whereNumber(['patient', 'evaluation']);
        Route::delete('/{patient}/evaluations/{evaluation}', [ClinicalEvaluationController::class, 'destroy'])->name('patients.evaluations.destroy')->middleware('permission:patients.personal-page.manageEvaluations')->whereNumber(['patient', 'evaluation']);
        Route::get('/schedule/{patient}/clinics', [PatientController::class, 'getEnrolledClinics'])->name('patients.getEnrolledClinics')->middleware('permission:patients.personal-page.viewAppointments');
        Route::get('/schedule-clinics/options', [PatientController::class, 'getScheduleClinicOptions'])->name('patients.scheduleClinicOptions')->middleware('permission:patients.personal-page.viewAppointments');
        Route::get('/schedule/{clinic}/periods', [PatientController::class, 'getClinicPeriods'])->name('patients.getClinicPeriods')->middleware('permission:patients.personal-page.viewAppointments');
        Route::get('/schedule/{patient}/students', [PatientController::class, 'getClinicStudents'])->name('patients.getClinicStudents')->middleware('permission:patients.personal-page.viewAppointments');
        Route::get('/next-code', [PatientController::class, 'nextCode'])->name('patients.next-code')->middleware('permission:pre-patients.convert');
    });

    Route::prefix('users')->group(function () {
        Route::get('/', [UsersController::class, 'index'])->name('users.index')->middleware('permission:users.view');
        Route::get('/table', [UsersController::class, 'table'])->name('users.table')->middleware('permission:users.view');
        Route::get('/{user}', [UsersController::class, 'show'])->name('users.show');
        Route::post('/', [UsersController::class, 'store'])->name('users.store')->middleware('permission:users.create');
        Route::patch('/{user}', [UsersController::class, 'update'])->name('users.update')->middleware('permission:users.personal-page.updatePersonalData');
        Route::patch('/{user}/role', [UsersController::class, 'updateRole'])->name('users.update.role')->middleware('permission:users.personal-page.updateRole');
        Route::post('/resend-invite/{user}', [UsersController::class, 'resendInvite'])->name('users.resend-invite')->middleware('permission:users.invite');
        Route::delete('/deactivate/{user}', [UsersController::class, 'deactivate'])->name('users.deactivate')->middleware('permission:users.deactivate');
        Route::delete('/activate/{user}', [UsersController::class, 'activate'])->name('users.activate')->middleware('permission:users.activate');
        Route::delete('/{user}', [UsersController::class, 'destroy'])->name('users.destroy')->middleware('permission:users.delete');
        Route::get('/logs', [ActionLogsController::class, 'index'])->name('action-logs.index')->middleware('permission:action-logs.view');
    });

    Route::prefix('attendance')->group(function () {
        Route::get('/clinics', [AttendanceController::class, 'clinics'])->name('attendance.index')->middleware('permission:attendance.view');
        Route::get('/clinics/table', [AttendanceController::class, 'clinicsTable'])->name('attendance.clinics.table');
        Route::get('/clinics/{clinic}', [AttendanceController::class, 'showClinic'])->name('attendance.showClinic')->middleware('permission:attendance.view');
        Route::get('/clinics/{clinic}/dates', [AttendanceController::class, 'getDates'])->name('attendance.dates')->middleware('permission:attendance.view');
        Route::get('/schedule-slots/{slot}/students', [AttendanceController::class, 'getStudents'])->name('attendance.students')->middleware('permission:attendance.view');
        Route::put('/schedule-slots/{slot}', [AttendanceController::class, 'updateAttendance'])->name('attendance.updateAttendance')->middleware('permission:attendance.update');
        Route::post('/schedule-slots/{slot}/reopenings', [AttendanceReopeningController::class, 'store'])->name('attendance.reopenings.store')->middleware('permission:attendance.update');

        Route::middleware(['role:admin', 'permission:attendance.update'])->group(function () {
            Route::get('/reopenings', [AttendanceReopeningController::class, 'index'])->name('attendance.reopenings.index');
            Route::patch('/reopenings/{reopening}', [AttendanceReopeningController::class, 'update'])->name('attendance.reopenings.update');
        });
    });

    Route::prefix('appointments-confirmation')->name('appointments-confirmation.')->group(function () {
        Route::get('/', [AppointmentConfirmationController::class, 'index'])->name('appointments-confirmation.index')->middleware('permission:appointments-confirmation.view');
        Route::get('/list', [AppointmentConfirmationController::class, 'list'])->name('appointments-confirmation.list')->middleware('permission:appointments-confirmation.view');
        Route::patch('/{appointment}/status', [AppointmentConfirmationController::class, 'updateStatus'])->name('appointments-confirmation.updateStatus')->middleware('permission:appointments-confirmation.update');
    });

    Route::prefix('clinics-management')->name('clinics-management.')->group(function () {
        Route::get('/', [ClinicManagementController::class, 'index'])->name('index')->middleware('permission:clinics-management.view');
        Route::get('/clinicsTable', [ClinicManagementController::class, 'clinicsTable'])->name('clinics-management.table')->middleware('permission:clinics-management.view');
        Route::get('/{clinic}', [ClinicManagementController::class, 'show'])->name('show')->middleware('permission:clinics-management.view');
        Route::get('/{clinic}/table', [ClinicManagementController::class, 'table'])->name('table')->middleware('permission:clinics-management.view');
        Route::post('/{clinic}/enroll', [ClinicManagementController::class, 'enroll'])->name('enroll')->middleware('permission:clinics-management.enrollClinic');
        Route::delete('/{clinic}/remove-enrollment/{prePatient}', [ClinicManagementController::class, 'removeEnrollment'])->name('remove-enrollment')->middleware('permission:clinics-management.removeEnrollmentClinic');
        Route::post('/{clinic}/waiting-list', [ClinicManagementController::class, 'storeWaitingList'])->name('storeWaitingList')->middleware('permission:clinics-management.addPatientToWaitingList');
    });

    Route::prefix('action-logs')->group(function () {
        Route::get('/users/{user}/table', [ActionLogsController::class, 'userTable'])->name('action-logs.users.table')->middleware('permission:action-logs.view');
        Route::get('/students/{student}/table', [ActionLogsController::class, 'studentTable'])->name('action-logs.students.table')->middleware('permission:action-logs.view');
        Route::get('/patients/{patient}/table', [ActionLogsController::class, 'patientTable'])->name('action-logs.patients.table')->middleware('permission:action-logs.view');
        Route::get('/filters', [ActionLogsController::class, 'filters'])->name('action-logs.filters')->middleware('permission:action-logs.view');
    });

    Route::prefix('pre-patients')->group(function () {
        Route::get('/', [PrePatientController::class, 'index'])->name('pre-patients.index')->middleware('permission:pre-patients.view');
        Route::get('/table', [PrePatientController::class, 'table'])->name('pre-patients.table')->middleware('permission:pre-patients.view');
        Route::post('/', [PrePatientController::class, 'store'])->name('pre-patients.store')->middleware('permission:pre-patients.create');
        Route::put('/{prePatient}', [PrePatientController::class, 'update'])->name('pre-patients.update')->middleware('permission:pre-patients.update');
        Route::delete('/{prePatient}', [PrePatientController::class, 'destroy'])->name('pre-patients.destroy')->middleware('permission:pre-patients.delete');
        Route::post('/{prePatient}/convert', [PrePatientController::class, 'convert'])->name('pre-patients.convert')->middleware('permission:pre-patients.convert');
        Route::post('/{prePatient}/undo-conversion', [PrePatientController::class, 'undoConversion'])->name('pre-patients.undo-conversion')->middleware('permission:pre-patients.convert');
        Route::get('/options/{clinic}', [PrePatientController::class, 'availablePrePatients'])->name('pre-patients.availablePrePatients')->middleware('permission:clinics-management.addPatientToWaitingList');
    });
});
