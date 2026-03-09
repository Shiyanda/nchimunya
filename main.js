// E-Governance System - Main JavaScript
// Student Project - Local Council Services

// Initialize demo data
if(!localStorage.getItem('demo_applications')) {
    var sampleApps = [
        { id: 1, application_id: 1, first_name: 'John', last_name: 'Doe', email: 'john@example.com', service_type: 'permit', application_number: 'APP-001', status: 'pending', application_date: new Date().toISOString() },
        { id: 2, application_id: 2, first_name: 'Jane', last_name: 'Smith', email: 'jane@example.com', service_type: 'certificate', application_number: 'APP-002', status: 'approved', application_date: new Date().toISOString() },
        { id: 3, application_id: 3, first_name: 'Bob', last_name: 'Johnson', email: 'bob@example.com', service_type: 'permit', application_number: 'APP-003', status: 'pending', application_date: new Date().toISOString() }
    ];
    localStorage.setItem('demo_applications', JSON.stringify(sampleApps));
}

// Login function
async function login(email, password) {
    // Check admin
    if(email === 'admin@gmail.com' && password === 'admin1') {
        var user = { id: 1, email: 'admin@gmail.com', role: 'admin', first_name: 'Admin', last_name: 'User' };
        localStorage.setItem('currentUser', JSON.stringify(user));
        return { success: true, user: user };
    }
    
    // Check demo users
    var demoUsers = JSON.parse(localStorage.getItem('demo_users') || '[]');
    var user = demoUsers.find(u => u.email === email && u.password === password);
    if(user) {
        localStorage.setItem('currentUser', JSON.stringify(user));
        return { success: true, user: user };
    }
    
    return { success: false, message: 'Invalid credentials' };
}

// Register function
async function register(firstName, lastName, email, phone, password, address) {
    var demoUsers = JSON.parse(localStorage.getItem('demo_users') || '[]');
    
    if(demoUsers.find(u => u.email === email)) {
        return { success: false, message: 'Email already exists' };
    }
    
    var newUser = {
        id: demoUsers.length + 1,
        first_name: firstName,
        last_name: lastName,
        email: email,
        password: password,
        role: 'citizen'
    };
    
    demoUsers.push(newUser);
    localStorage.setItem('demo_users', JSON.stringify(demoUsers));
    
    return { success: true };
}

// Get user applications
async function getUserApplications() {
    var user = JSON.parse(localStorage.getItem('currentUser'));
    if(!user) return [];
    
    var apps = JSON.parse(localStorage.getItem('demo_applications') || '[]');
    return apps.filter(a => a.email === user.email);
}

// Get all applications (admin)
async function getAllApplications() {
    var user = JSON.parse(localStorage.getItem('currentUser'));
    if(!user || user.role !== 'admin') return [];
    
    return JSON.parse(localStorage.getItem('demo_applications') || '[]');
}

// Submit application
async function submitApplication(serviceType, serviceId, description) {
    var user = JSON.parse(localStorage.getItem('currentUser'));
    if(!user) return { success: false, message: 'Please login' };
    
    var apps = JSON.parse(localStorage.getItem('demo_applications') || '[]');
    var newApp = {
        id: apps.length + 1,
        application_id: apps.length + 1,
        first_name: user.first_name,
        last_name: user.last_name,
        email: user.email,
        service_type: serviceType,
        service_id: serviceId || '',
        application_number: 'APP-' + (Math.floor(Math.random() * 9000) + 1000),
        status: 'pending',
        application_date: new Date().toISOString()
    };
    
    apps.push(newApp);
    localStorage.setItem('demo_applications', JSON.stringify(apps));
    
    return { success: true, application_number: newApp.application_number };
}

// Update application status (admin)
async function updateApplicationStatus(appId, status, notes) {
    var apps = JSON.parse(localStorage.getItem('demo_applications') || '[]');
    var idx = apps.findIndex(a => a.application_id === appId);
    
    if(idx !== -1) {
        apps[idx].status = status;
        apps[idx].review_notes = notes;
        localStorage.setItem('demo_applications', JSON.stringify(apps));
        return { success: true };
    }
    
    return { success: false, message: 'Application not found' };
}

// Get stats for admin
async function getStats() {
    var apps = JSON.parse(localStorage.getItem('demo_applications') || '[]');
    return {
        total: apps.length,
        pending: apps.filter(a => a.status === 'pending').length,
        approved: apps.filter(a => a.status === 'approved').length,
        rejected: apps.filter(a => a.status === 'rejected').length
    };
}

