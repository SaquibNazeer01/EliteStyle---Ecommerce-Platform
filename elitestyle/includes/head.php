<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    :root {
        --primary: #6C63FF;
        --dark: #2A2A2A;
        --light: #F9F9F9;
    }
    
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background-color: #f5f7fb;
    }
    
    .admin-container {
        display: flex;
        min-height: 100vh;
    }
    
    .admin-sidebar {
        width: 250px;
        background: var(--dark);
        color: white;
        padding: 1.5rem;
        position: fixed;
        height: 100vh;
    }
    
    .admin-main {
        flex: 1;
        margin-left: 250px;
        padding: 2rem;
    }
    
    .card {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .table th, .table td {
        padding: 1rem;
        border-bottom: 1px solid #eee;
    }
    
    .table th {
        background: #f9f9f9;
        font-weight: 600;
    }
    
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.4);
    }
    
    .modal-content {
        background-color: white;
        margin: 10% auto;
        padding: 2rem;
        border-radius: 8px;
        width: 50%;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }
    
    .close {
        float: right;
        font-size: 1.5rem;
        cursor: pointer;
    }
    
    .form-group {
        margin-bottom: 1rem;
    }
    
    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    
    .btn {
        padding: 0.75rem 1.5rem;
        border-radius: 4px;
        cursor: pointer;
        border: none;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
    }
    
    .btn-secondary {
        background: #6c757d;
        color: white;
    }
    
    .btn-sm {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
    }
    
    .alert {
        padding: 1rem;
        border-radius: 4px;
        margin-bottom: 1.5rem;
    }
    
    .alert-success {
        background: #d4edda;
        color: #155724;
    }
    
    .alert-danger {
        background: #f8d7da;
        color: #721c24;
    }
    
    .pagination {
        display: flex;
        gap: 0.5rem;
        margin-top: 1.5rem;
    }
    
    .status-badge {
        padding: 0.35rem 0.75rem;
        border-radius: 50px;
        font-size: 0.8rem;
        font-weight: 600;
    }
    
    .badge-pending { background: #FFF3E0; color: #FF9800; }
    .badge-processing { background: #E3F2FD; color: #2196F3; }
    .badge-shipped { background: #E8F5E9; color: #4CAF50; }
    .badge-completed { background: #E8F5E9; color: #2E7D32; }
    .badge-cancelled { background: #FFEBEE; color: #C62828; }
</style>