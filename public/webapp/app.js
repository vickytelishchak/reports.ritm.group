// Telegram Web App
const tg = window.Telegram.WebApp;
tg.expand();
tg.MainButton.setText('Зберегти звіт');
tg.MainButton.show();

// Config must be loaded before this script via config.js
const API_BASE = FORM_CONFIG.apiBase;

// State
let managers = [];
let cities = [];
let currentUserId = null;

// Elements
const form = document.getElementById('reportForm');
const loading = document.getElementById('loading');
const errorDiv = document.getElementById('error');
const successDiv = document.getElementById('success');
const metricsContainer = document.getElementById('metricsContainer');

// Base form elements
const managerSelect = document.getElementById('manager');
const dateInput = document.getElementById('date');
const citySelect = document.getElementById('city');
const categorySelect = document.getElementById('category');
const projectSelect = document.getElementById('project');
const categoryGroup = document.getElementById('categoryGroup');
const projectGroup = document.getElementById('projectGroup');

// Build metric fields from config
function buildMetricFields() {
    // Set page title
    document.getElementById('formTitle').textContent = FORM_CONFIG.title;
    document.getElementById('formSubtitle').textContent = FORM_CONFIG.subtitle;

    FORM_CONFIG.sections.forEach(section => {
        const sectionTitle = document.createElement('div');
        sectionTitle.className = 'section-title';
        sectionTitle.textContent = section.title;
        metricsContainer.appendChild(sectionTitle);

        const grid = document.createElement('div');
        grid.className = 'metrics-grid';

        section.fields.forEach(field => {
            const card = document.createElement('div');
            card.className = 'metric-card';

            const label = document.createElement('label');
            label.setAttribute('for', field.id);
            label.textContent = field.label;
            card.appendChild(label);

            if (field.type === 'text') {
                const textarea = document.createElement('textarea');
                textarea.id = field.id;
                textarea.rows = 3;
                textarea.placeholder = field.hint || '';
                card.appendChild(textarea);
            } else {
                const input = document.createElement('input');
                input.type = 'number';
                input.id = field.id;
                input.min = '0';
                input.value = field.default ?? 0;
                if (field.type === 'percent') {
                    input.max = '100';
                }
                card.appendChild(input);
            }

            if (field.hint && field.type !== 'text') {
                const hint = document.createElement('p');
                hint.className = 'info-text';
                hint.textContent = field.hint;
                card.appendChild(hint);
            }

            grid.appendChild(card);
        });

        metricsContainer.appendChild(grid);
    });
}

// Initialize
async function init() {
    try {
        buildMetricFields();

        currentUserId = tg.initDataUnsafe?.user?.id;
        if (!currentUserId) {
            throw new Error('Не вдалося отримати ID користувача');
        }

        dateInput.value = new Date().toISOString().split('T')[0];

        await Promise.all([loadManagers(), loadCities()]);

        loading.classList.add('hidden');
        form.classList.remove('hidden');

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
            categories.forEach(cat => {
                const option = document.createElement('option');
                option.value = cat;
                option.textContent = cat;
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
            projects.forEach(proj => {
                const option = document.createElement('option');
                option.value = proj.project;
                option.textContent = proj.project;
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
    citySelect.addEventListener('change', (e) => {
        const city = e.target.value;
        if (city) {
            loadCategories(city);
        } else {
            categoryGroup.classList.add('hidden');
            projectGroup.classList.add('hidden');
        }
    });

    categorySelect.addEventListener('change', (e) => {
        const category = e.target.value;
        const city = citySelect.value;
        if (city && category) {
            loadProjects(city, category);
        } else {
            projectGroup.classList.add('hidden');
        }
    });

    tg.MainButton.onClick(submitForm);
}

// Collect dynamic field values from config
function collectFieldValues() {
    const values = {};
    FORM_CONFIG.sections.forEach(section => {
        section.fields.forEach(field => {
            const el = document.getElementById(field.id);
            if (!el) return;

            if (field.type === 'text') {
                values[field.id] = el.value || '';
            } else {
                values[field.id] = parseInt(el.value) || 0;
            }
        });
    });
    return values;
}

// Submit form
async function submitForm() {
    try {
        errorDiv.classList.add('hidden');
        successDiv.classList.add('hidden');

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        tg.MainButton.showProgress();
        tg.MainButton.disable();

        const formData = {
            telegram_id: currentUserId,
            manager: managers.find(m => m.telegram_id == managerSelect.value)?.name,
            date: dateInput.value,
            city: citySelect.value,
            category: categorySelect.value || null,
            project: projectSelect.value || null,
            ...collectFieldValues()
        };

        const response = await fetch(`${API_BASE}/save-report.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const result = await response.json();

        if (result.success) {
            showSuccess(result.message || 'Звіт успішно збережено!');
            setTimeout(() => tg.close(), 1500);
        } else {
            throw new Error(result.error || 'Невідома помилка');
        }
    } catch (error) {
        showError('Помилка збереження: ' + error.message);
        tg.MainButton.enable();
        tg.MainButton.hideProgress();
    }
}

function showError(message) {
    errorDiv.textContent = message;
    errorDiv.classList.remove('hidden');
    window.scrollTo(0, 0);
}

function showSuccess(message) {
    successDiv.textContent = message;
    successDiv.classList.remove('hidden');
    window.scrollTo(0, 0);
}

init();
