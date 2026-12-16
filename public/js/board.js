// 定义Backend API的URL，前端会通过这个URL来获取任务数据 
const API_URL = '/api/tasks';

const form = document.getElementById('task-form');
const formError = document.getElementById('form-error');
const formTitle = document.getElementById('form-title');
const submitButton = document.getElementById('submit-button');
const cancelButton = document.getElementById('cancel-button');

// 从 API 拿到的所有任务，放在这里
let tasks = [];
// null = 新增模式；有数字 = 正在编辑这个 id 的任务
let editingTaskId = null;

// ---------- 小工具 ----------

// 建一个 HTML 元素，顺便设定 class 和文字
function createElement(tag, className, text) {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text) element.textContent = text;
    return element;
}

function showError(message) {
    formError.textContent = message;
    formError.hidden = false;
}

function hideError() {
    formError.hidden = true;
}

// ---------- 跟 API 拿数据 ----------

async function loadTasks() {
    try {
        const response = await fetch(API_URL, { headers: { Accept: 'application/json' } });
        //await fetch() 是一个异步操作，它会返回一个 Promise 对象，表示请求的结果。await 会暂停代码执行，直到 Promise 对象被解决（resolved）或拒绝（rejected）。
        //
        if (!response.ok) throw new Error();

        tasks = await response.json(); // 解析 JSON 数据，并赋值给 tasks 变量(JSON -> JS对象)
        renderBoard();
    } catch {
        showError('Could not load tasks. Please refresh the page.');
    }
}

// 送请求给 API。出错时丢出一个带有清楚信息的错误
async function sendRequest(url, method, data) {
    const response = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: data ? JSON.stringify(data) : undefined,
    });

    if (!response.ok) {
        const body = await response.json().catch(() => ({}));
        const messages = body.errors
            ? Object.values(body.errors).flat()          // 422：每个字段的错误
            : [body.message ?? 'Something went wrong.']; // 其他错误，例如 404
        throw new Error(messages.join(' '));
    }

    return response;
}

// ---------- 把任务画到页面上 ----------

function renderBoard() {
    document.querySelectorAll('.column').forEach((column) => {
        //先找到每个 column 的 status，然后在 tasks 里找出对应的任务
        const status = column.dataset.status;
        const list = column.querySelector('.task-list');
        const columnTasks = tasks.filter((task) => task.status === status);

        list.replaceChildren(); // 先清空，再重新放

        if (columnTasks.length === 0) {
            list.append(createElement('li', 'empty', 'No tasks'));
            return;
        }

        columnTasks.forEach((task) => list.append(createTaskCard(task)));
    });
}

function createTaskCard(task) {
    const card = createElement('li', 'task');
    if (task.is_overdue) card.classList.add('overdue');

    card.append(createElement('h3', null, task.title));

    if (task.description) {
        card.append(createElement('p', null, task.description));
    }

    const meta = createElement('div', 'meta', task.due_date ? `Due ${task.due_date}` : 'No due date');
    if (task.is_overdue) {
        meta.append(createElement('span', 'overdue-label', ' · Overdue'));
    }
    card.append(meta);

    // ---- 操作区：改状态 + 删除 ----
    const actions = createElement('div', 'actions');

    // 复制表单里的状态选单，这样选项永远和表单一样
    const statusSelect = form.elements.status.cloneNode(true);
    statusSelect.value = task.status;
    statusSelect.addEventListener('change', () => updateTask(task.id, { status: statusSelect.value }));

    const deleteButton = createElement('button', 'danger', 'Delete');
    deleteButton.type = 'button';
    deleteButton.addEventListener('click', () => deleteTask(task));

    const editButton = createElement('button', 'secondary', 'Edit');
    editButton.type = 'button';
    editButton.addEventListener('click', () => startEditing(task));

    actions.append(statusSelect, editButton, deleteButton);
    card.append(actions);

    return card;
}

// 进入编辑模式：把任务内容填进表单
function startEditing(task) {
    editingTaskId = task.id;

    form.elements.title.value = task.title;
    form.elements.description.value = task.description ?? '';
    form.elements.status.value = task.status;
    form.elements.due_date.value = task.due_date ?? '';

    formTitle.textContent = 'Edit task';
    submitButton.textContent = 'Save changes';
    cancelButton.hidden = false;
    hideError();

    form.scrollIntoView({ behavior: 'smooth' }); // 滑到表单
    form.elements.title.focus();                 // 游标放进标题栏
}

// 离开编辑模式：清空表单，变回新增模式
function stopEditing() {
    editingTaskId = null;
    form.reset();

    formTitle.textContent = 'Add a task';
    submitButton.textContent = 'Add task';
    cancelButton.hidden = true;
    hideError();
}

cancelButton.addEventListener('click', stopEditing);

// ---------- 表单 ----------
form.addEventListener('submit', async (event) => {
    event.preventDefault(); // 不要让浏览器自己重新整理页面
    hideError();

    try {
        const data = Object.fromEntries(new FormData(form));

        if (editingTaskId) {
            await sendRequest(`${API_URL}/${editingTaskId}`, 'PATCH', data); // 编辑模式
        } else {
            await sendRequest(API_URL, 'POST', data);                         // 新增模式
        }

        stopEditing();     // 清空表单，回到新增模式
        await loadTasks(); // 重新载入看板
    } catch (error) {
        showError(error.message);
    }
});

// 修改任务（例如改状态）
async function updateTask(id, data) {
    hideError();
    try {
        await sendRequest(`${API_URL}/${id}`, 'PATCH', data);
    } catch (error) {
        showError(error.message);
    }
    await loadTasks();
}

// 删除任务，先问一下确定吗
async function deleteTask(task) {
    if (!confirm(`Delete "${task.title}"?`)) return;

    hideError();
    try {
        await sendRequest(`${API_URL}/${task.id}`, 'DELETE');
        if (task.id === editingTaskId) stopEditing();
    } catch (error) {
        showError(error.message);
    }
    await loadTasks();
}

// 页面打开时，马上载入任务
loadTasks();