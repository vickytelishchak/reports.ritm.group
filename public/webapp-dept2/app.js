// Telegram Web App — Відділ 2
const tg = window.Telegram.WebApp;
tg.expand();
tg.MainButton.setText('Зберегти звіт');
tg.MainButton.show();

const API_BASE = FORM_CONFIG.apiBase;

// State
let currentManager = null; // { name, team, city, categories, telegram_id }
let currentFormType = null;

// Elements
const form = document.getElementById('reportForm');
const loading = document.getElementById('loading');
const errorDiv = document.getElementById('error');
const successDiv = document.getElementById('success');
const metricsContainer = document.getElementById('metricsContainer');
const managerNameDiv = document.getElementById('managerName');
const managerIdInput = document.getElementById('managerId');
const cityNameDiv = document.getElementById('cityName');
const cityInput = document.getElementById('city');
const teamInput = document.getElementById('team');
const dateSelect = document.getElementById('date');
const categorySelect = document.getElementById('category');
const categoryGroup = document.getElementById('categoryGroup');

// Initialize
async function init() {
    try {
        document.getElementById('formTitle').textContent = FORM_CONFIG.title;
        document.getElementById('formSubtitle').textContent = FORM_CONFIG.subtitle;

        const userId = tg.initDataUnsafe?.user?.id;
        if (!userId) {
            throw new Error('Не вдалося отримати ID користувача');
        }

        // Завантажити інформацію про менеджера
        const response = await fetch(`${API_BASE}/get-manager-info.php?telegram_id=${userId}`);
        const data = await response.json();

        if (data.error) {
            throw new Error(data.error);
        }

        currentManager = data;
        currentManager.telegram_id = String(userId);

        // Заповнити поля менеджера
        managerNameDiv.textContent = currentManager.name;
        managerIdInput.value = currentManager.telegram_id;
        cityNameDiv.textContent = currentManager.city;
        cityInput.value = currentManager.city;
        teamInput.value = currentManager.team;

        // Заповнити дату (сьогодні / вчора)
        fillDateOptions();

        // Заповнити категорії менеджера
        fillCategories(currentManager.categories);

        loading.classList.add('hidden');
        form.classList.remove('hidden');

        setupEventListeners();
    } catch (error) {
        showError('Помилка ініціалізації: ' + error.message);
        loading.classList.add('hidden');
    }
}

// Заповнити select дати: сьогодні та вчора
function fillDateOptions() {
    const today = new Date();
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1);

    const format = (d) => d.toISOString().split('T')[0];
    const formatLabel = (d) => {
        const dd = String(d.getDate()).padStart(2, '0');
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        return `${dd}.${mm}`;
    };

    dateSelect.innerHTML = '';

    const todayOpt = document.createElement('option');
    todayOpt.value = format(today);
    todayOpt.textContent = `Сьогодні (${formatLabel(today)})`;
    todayOpt.selected = true;
    dateSelect.appendChild(todayOpt);

    const yesterdayOpt = document.createElement('option');
    yesterdayOpt.value = format(yesterday);
    yesterdayOpt.textContent = `Вчора (${formatLabel(yesterday)})`;
    dateSelect.appendChild(yesterdayOpt);
}

// Заповнити select категорій
function fillCategories(categories) {
    categorySelect.innerHTML = '';

    if (!categories || categories.length === 0) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'Немає доступних категорій';
        categorySelect.appendChild(opt);
        return;
    }

    if (categories.length === 1) {
        // Одна категорія — автовибір
        const opt = document.createElement('option');
        opt.value = categories[0];
        opt.textContent = categories[0];
        opt.selected = true;
        categorySelect.appendChild(opt);
        rebuildMetrics(categories[0]);
    } else {
        // Кілька категорій — select
        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = 'Виберіть категорію';
        categorySelect.appendChild(defaultOpt);

        categories.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c;
            opt.textContent = c;
            categorySelect.appendChild(opt);
        });
    }
}

// Перебудувати поля метрик залежно від категорії
function rebuildMetrics(category) {
    metricsContainer.innerHTML = '';

    if (!category) {
        currentFormType = null;
        return;
    }

    const formTypeKey = FORM_CONFIG.categoryFormType[category.toLowerCase()];
    if (!formTypeKey) {
        console.error('Unknown category form type:', category);
        return;
    }

    currentFormType = formTypeKey;
    const formType = FORM_CONFIG.formTypes[formTypeKey];

    formType.sections.forEach(section => {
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
                input.placeholder = '0';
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

// Зібрати значення полів метрик
function collectFieldValues() {
    if (!currentFormType) return {};

    const formType = FORM_CONFIG.formTypes[currentFormType];
    const values = {};

    formType.sections.forEach(section => {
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

// Event listeners
function setupEventListeners() {
    categorySelect.addEventListener('change', (e) => {
        rebuildMetrics(e.target.value);
    });

    tg.MainButton.onClick(submitForm);
}

// Відправити форму
async function submitForm() {
    try {
        errorDiv.classList.add('hidden');
        successDiv.classList.add('hidden');

        if (!categorySelect.value) {
            showError('Виберіть категорію');
            return;
        }

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        tg.MainButton.showProgress();
        tg.MainButton.disable();

        const formData = {
            telegram_id: currentManager.telegram_id,
            manager: currentManager.name,
            date: dateSelect.value,
            city: cityInput.value,
            team: teamInput.value,
            category: categorySelect.value,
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
