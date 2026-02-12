// Telegram Web App
const tg = window.Telegram.WebApp;
tg.expand();
tg.MainButton.setText('Зберегти звіт');
tg.MainButton.show();

// API Base URL - замініть на ваш домен
const API_BASE = window.location.origin + '/api';

// State
let managers = [];
let cities = [];
let currentUserId = null;

// Elements
const form = document.getElementById('reportForm');
const loading = document.getElementById('loading');
const errorDiv = document.getElementById('error');
const successDiv = document.getElementById('success');

// Form fields
const managerSelect = document.getElementById('manager');
const dateInput = document.getElementById('date');
const citySelect = document.getElementById('city');
const categorySelect = document.getElementById('category');
const projectSelect = document.getElementById('project');
const categoryGroup = document.getElementById('categoryGroup');
const projectGroup = document.getElementById('projectGroup');

// Initialize
async function init() {
    try {
        // Get user ID from Telegram
        currentUserId = tg.initDataUnsafe?.user?.id;
        if (!currentUserId) {
            throw new Error('Не вдалося отримати ID користувача');
        }

        // Set today's date
        dateInput.value = new Date().toISOString().split('T')[0];

        // Load data
        await Promise.all([
            loadManagers(),
            loadCities()
        ]);

        // Show form
        loading.classList.add('hidden');
        form.classList.remove('hidden');

        // Setup event listeners
        setupEventListeners();

    } catch (error) {
        showError('Помилка ініціалізації: ' + error.message);
        loading.classList.add('hidden');
    }
}

// Load managers
async function loadManagers() {
    const response = await fetch(`${API_BASE}/get-managers.php`);
    const data = await response.json();
    
    if (data.error) throw new Error(data.error);
    
    managers = data;
    
    managers.forEach(manager => {
        const option = document.createElement('option');
        option.value = manager.telegram_id;
        option.textContent = manager.name;
        
        // Pre-select current user if they are a manager
        if (manager.telegram_id == currentUserId) {
            option.selected = true;
        }
        
        managerSelect.appendChild(option);
    });
}

// Load cities
async function loadCities() {
    const response = await fetch(`${API_BASE}/get-cities.php`);
    const data = await response.json();
    
    if (data.error) throw new Error(data.error);
    
    cities = data;
    
    cities.forEach(city => {
        const option = document.createElement('option');
        option.value = city;
        option.textContent = city;
        citySelect.appendChild(option);
    });
}

// Load categories for selected city
async function loadCategories(city) {
    try {
        categorySelect.innerHTML = '<option value="">Виберіть категорію</option>';
        projectSelect.innerHTML = '<option value="">Виберіть проєкт</option>';
        
        const response = await fetch(`${API_BASE}/get-categories.php?city=${encodeURIComponent(city)}`);
        const categories = await response.json();
        
        if (categories.error) throw new Error(categories.error);
        
        if (categories.length > 0) {
            categoryGroup.classList.remove('hidden');
            categories.forEach(category => {
                const option = document.createElement('option');
                option.value = category;
                option.textContent = category;
                categorySelect.appendChild(option);
            });
        } else {
            categoryGroup.classList.add('hidden');
            projectGroup.classList.add('hidden');
        }
    } catch (error) {
        console.error('Error loading categories:', error);
    }
}

// Load projects for selected city and category
async function loadProjects(city, category) {
    try {
        projectSelect.innerHTML = '<option value="">Виберіть проєкт</option>';
        
        const response = await fetch(
            `${API_BASE}/get-projects.php?city=${encodeURIComponent(city)}&category=${encodeURIComponent(category)}`
        );
        const projects = await response.json();
        
        if (projects.error) throw new Error(projects.error);
        
        if (projects.length > 0) {
            projectGroup.classList.remove('hidden');
            projects.forEach(project => {
                const option = document.createElement('option');
                option.value = project.project;
                option.textContent = project.project;
                projectSelect.appendChild(option);
            });
        } else {
            projectGroup.classList.add('hidden');
        }
    } catch (error) {
        console.error('Error loading projects:', error);
    }
}

// Setup event listeners
function setupEventListeners() {
    // City change
    citySelect.addEventListener('change', (e) => {
        const city = e.target.value;
        if (city) {
            loadCategories(city);
        } else {
            categoryGroup.classList.add('hidden');
            projectGroup.classList.add('hidden');
        }
    });

    // Category change
    categorySelect.addEventListener('change', (e) => {
        const category = e.target.value;
        const city = citySelect.value;
        if (city && category) {
            loadProjects(city, category);
        } else {
            projectGroup.classList.add('hidden');
        }
    });

    // Main button click
    tg.MainButton.onClick(submitForm);
}

// Submit form
async function submitForm() {
    try {
        // Hide previous messages
        errorDiv.classList.add('hidden');
        successDiv.classList.add('hidden');

        // Validate form
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        // Disable button
        tg.MainButton.showProgress();
        tg.MainButton.disable();

        // Collect data
        const formData = {
            telegram_id: currentUserId,
            manager: managers.find(m => m.telegram_id == managerSelect.value)?.name,
            date: dateInput.value,
            city: citySelect.value,
            category: categorySelect.value || null,
            project: projectSelect.value || null,
            leads_transferred: parseInt(document.getElementById('leads_transferred').value) || 0,
            shows_organized: parseInt(document.getElementById('shows_organized').value) || 0,
            owner_meetings: parseInt(document.getElementById('owner_meetings').value) || 0,
            crm_added: parseInt(document.getElementById('crm_added').value) || 0,
            site_added: parseInt(document.getElementById('site_added').value) || 0,
            edits: parseInt(document.getElementById('edits').value) || 0,
            successful_calls: parseInt(document.getElementById('successful_calls').value) || 0,
            calls_on_forward: parseInt(document.getElementById('calls_on_forward').value) || 0,
            calls_accepted_line: parseInt(document.getElementById('calls_accepted_line').value) || 0,
            calls_accepted_forward: parseInt(document.getElementById('calls_accepted_forward').value) || 0,
        };

        // Send to API
        const response = await fetch(`${API_BASE}/save-report.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(formData)
        });

        const result = await response.json();

        if (result.success) {
            showSuccess(result.message || 'Звіт успішно збережено!');
            
            // Close app after 1.5 seconds
            setTimeout(() => {
                tg.close();
            }, 1500);
        } else {
            throw new Error(result.error || 'Невідома помилка');
        }

    } catch (error) {
        showError('Помилка збереження: ' + error.message);
        tg.MainButton.enable();
        tg.MainButton.hideProgress();
    }
}

// Show error
function showError(message) {
    errorDiv.textContent = message;
    errorDiv.classList.remove('hidden');
    window.scrollTo(0, 0);
}

// Show success
function showSuccess(message) {
    successDiv.textContent = message;
    successDiv.classList.remove('hidden');
    window.scrollTo(0, 0);
}

// Start initialization
init();