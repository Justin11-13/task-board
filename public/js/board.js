const API_URL = '/api/tasks';
// 定义Backend API的URL，前端通过这个URL获取和修改任务数据

const form = document.getElementById('task-form');
const formError = document.getElementById('form-error');
const formTitle = document.getElementById('form-title');
const submitButton = document.getElementById('submit-button');
const cancelButton = document.getElementById('cancel-button');
// 通过blade里面定义的id取得对应HTML元素的引用

let tasks = [];
// 暂时储存从API获取的所有任务

let editingTaskId = null;
// null代表新增模式，有数字代表正在编辑这个id的任务
// 这样新增和编辑就可以共用同一个form

function createElement(tag, className, text) {
    // Helper Function，减少重复代码，比如每次create button都需要写3行statement

    const element = document.createElement(tag);
    // 根据传入的tag创建HTML元素

    if (className) element.className = className;
    if (text) element.textContent = text;
    // 如果有传入className和text才设置对应的属性
    // 使用textContent而不是innerHTML，避免用户输入的内容被当成HTML执行（XSS）

    return element;
}

function showError(message) {
    formError.textContent = message;
    formError.hidden = false;
    // 设置错误信息并显示，class已经在blade里面定义了
}

function hideError() {
    formError.hidden = true;
    // 隐藏之前的error，避免下一次操作成功后还显示旧的错误信息
}

async function loadTasks() {
    // async function里面可以使用await等待异步操作完成

    try {
        const response = await fetch(API_URL, { headers: { Accept: 'application/json' } });
        // fetch默认使用GET method
        // Accept header告诉Backend我想要JSON格式的response
        // fetch返回Promise，await等待Promise完成，但不会阻塞整个网页

        if (!response.ok) {
            throw new Error(`HTTP Error: ${response.status}`);
        }
        // fetch收到404或500不会自动throw error，所以需要检查response.ok
        // HTTP status code 200-299才会返回true

        tasks = await response.json();
        // 解析JSON数据并赋值给tasks变量（JSON -> JS Array）

        renderBoard();
        // 将最新的任务数据显示在看板上

    } catch (error) {
        console.error(error);
        // 在browser console显示具体的error，方便debug

        showError('Could not load tasks. Please refresh the page.');
    }
}

async function sendRequest(url, method, data) {
    // 统一处理POST、PATCH和DELETE request，减少重复的fetch代码

    const response = await fetch(url, {
        method,
        // method是method: method的简写

        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        // Content-Type告诉Backend发送过去的数据是JSON

        body: data ? JSON.stringify(data) : undefined,
        // 如果有data就转换成JSON string，没有就不发送request body
    });

    if (!response.ok) {
        const body = await response.json().catch(() => ({}));
        // 尝试解析Backend返回的error，如果不是有效的JSON就返回空object

        const messages = body.errors
            ? Object.values(body.errors).flat()
            : [body.message ?? 'Something went wrong.'];
        // 如果是validation error，就通过Object.values取得每个field的错误信息
        // flat()将nested array转换成一维array
        // ??代表如果左边是null或者undefined，就使用右边的default value

        throw new Error(messages.join(' '));
        // join()将array里面的错误信息合并成string，再throw给调用者处理
    }

    return response;
    // 不直接return response.json()，因为DELETE成功时返回204，没有response body
}

function renderBoard() {
    document.querySelectorAll('.column').forEach((column) => {
        // 找到所有class="column"的HTML元素，然后逐个处理

        const status = column.dataset.status;
        // 取得blade里面data-status的值，比如todo

        const list = column.querySelector('.task-list');
        // 在当前column里面找到用来显示任务的list

        const columnTasks = tasks.filter((task) => task.status === status);
        // filter返回一个新的array，只保留status和当前column一样的任务

        list.replaceChildren();
        // 清空之前显示的任务，避免重新render时出现重复的task card

        if (columnTasks.length === 0) {
            list.append(createElement('li', 'empty', 'No tasks'));
            return;
        }
        // 如果没有任务就显示No tasks，然后结束当前column的处理

        columnTasks.forEach((task) => list.append(createTaskCard(task)));
        // 将每个task转换成HTML element，再加入对应的list
    });
}

function createTaskCard(task) {
    const card = createElement('li', 'task');
    // 创建整个task card的container

    if (task.is_overdue) card.classList.add('overdue');
    // is_overdue是Backend计算的boolean，如果是true就加入overdue的CSS class

    card.append(createElement('h3', null, task.title));
    // 第二个parameter是null，因为不需要额外的class

    if (task.description) {
        card.append(createElement('p', null, task.description));
    }
    // Description是optional，所以有内容才显示

    const meta = createElement('div', 'meta', task.due_date ? `Due ${task.due_date}` : 'No due date');
    // 使用ternary operator判断有没有due date

    if (task.is_overdue) {
        meta.append(createElement('span', 'overdue-label', ' · Overdue'));
    }

    card.append(meta);

    const actions = createElement('div', 'actions');
    // 创建用来放dropdown、Edit和Delete button的container

    const statusSelect = form.elements.status.cloneNode(true);
    // 复制form里面的status dropdown，true代表连同里面的option一起复制
    // 这样就不需要重新hardcode所有status

    statusSelect.value = task.status;
    // 将dropdown目前选中的value设置为这个task的status

    statusSelect.addEventListener('change', () => updateTask(task.id, { status: statusSelect.value }));
    // 监听dropdown的change event，只将修改后的status发送给Backend

    const deleteButton = createElement('button', 'danger', 'Delete');
    deleteButton.type = 'button';
    // 设置type为button，避免被当成submit button

    deleteButton.addEventListener('click', () => deleteTask(task));
    // 点击Delete时执行deleteTask，并传入当前的task object

    const editButton = createElement('button', 'secondary', 'Edit');
    editButton.type = 'button';
    editButton.addEventListener('click', () => startEditing(task));

    actions.append(statusSelect, editButton, deleteButton);
    card.append(actions);
    // 将所有操作按钮加入actions，再将actions加入task card

    return card;
}

function startEditing(task) {
    editingTaskId = task.id;
    // 储存正在编辑的task id，submit的时候就知道要修改哪个task

    form.elements.title.value = task.title;
    form.elements.description.value = task.description ?? '';
    form.elements.status.value = task.status;
    form.elements.due_date.value = task.due_date ?? '';
    // 通过form field的name取得对应的input，并填入当前task的数据
    // optional field如果是null就使用空string

    formTitle.textContent = 'Edit task';
    submitButton.textContent = 'Save changes';
    cancelButton.hidden = false;
    // 修改form的UI，让user知道现在是编辑模式

    hideError();

    form.scrollIntoView({ behavior: 'smooth' });
    // 自动scroll到form的位置

    form.elements.title.focus();
    // 将游标放进title input
}

function stopEditing() {
    editingTaskId = null;
    form.reset();
    // 退出编辑模式，并将form恢复成原本的default value

    formTitle.textContent = 'Add a task';
    submitButton.textContent = 'Add task';
    cancelButton.hidden = true;

    hideError();
}

cancelButton.addEventListener('click', stopEditing);
// 传入function的引用，不加()，因为点击Cancel时才执行

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    // 阻止浏览器默认的form submission，避免整个网页重新加载

    hideError();

    try {
        const data = Object.fromEntries(new FormData(form));
        // FormData根据form field的name和value取得数据
        // Object.fromEntries将这些数据转换成普通的JS object

        if (editingTaskId) {
            await sendRequest(`${API_URL}/${editingTaskId}`, 'PATCH', data);
        } else {
            await sendRequest(API_URL, 'POST', data);
        }
        // 根据editingTaskId判断是编辑还是新增任务

        stopEditing();
        await loadTasks();
        // 操作成功后恢复form，并重新获取最新的任务数据

    } catch (error) {
        showError(error.message);
        // 如果request失败就保留form里面的数据，让user修改后重新提交
    }
});

async function updateTask(id, data) {
    hideError();

    try {
        await sendRequest(`${API_URL}/${id}`, 'PATCH', data);
        // PATCH只需要发送要修改的field，不需要发送整个task object

    } catch (error) {
        showError(error.message);
    }

    await loadTasks();
    // 不管修改成功还是失败都重新获取任务
    // 如果修改失败，重新加载成功后dropdown会恢复成Backend的status
}

async function deleteTask(task) {
    if (!confirm(`Delete "${task.title}"?`)) return;
    // 如果user点击Cancel，confirm返回false，然后直接结束function

    hideError();

    try {
        await sendRequest(`${API_URL}/${task.id}`, 'DELETE');
        // DELETE通过URL指定要删除的task id，不需要request body

        if (task.id === editingTaskId) stopEditing();
        // 如果删除的task正在被编辑，就退出编辑模式

    } catch (error) {
        showError(error.message);
    }

    await loadTasks();
}

loadTasks();
// 页面打开并执行JS文件时，马上从Backend获取任务