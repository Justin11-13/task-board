<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Task Board</title>
    <link rel="stylesheet" href="{{ asset('css/board.css') }}">
</head>
<body>
    <header>
        <h1>Task Board</h1>
    </header>

    <main>
        {{-- 新增 / 编辑任务的表单 --}}
        <section class="form-card">
            <h2 id="form-title">Add a task</h2>

            <form id="task-form">
                <div class="form-row">
                    <label>
                        Title *
                        <input type="text" name="title" maxlength="100" required>
                    </label>

                    <label>
                        Status
                        <select name="status">
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}">{{ Str::headline($status) }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label>
                        Due date
                        <input type="date" name="due_date">
                    </label>
                </div>

                <label class="full-width">
                    Description
                    <textarea name="description" rows="2"></textarea>
                </label>

                <p id="form-error" class="error" hidden></p>

                <div class="form-actions">
                    <button type="submit" id="submit-button">Add task</button>
                    <button type="button" id="cancel-button" class="secondary" hidden>Cancel</button>
                </div>
            </form>
        </section>

        {{-- 看板：每个状态一栏 --}}
        <section class="board">
            @foreach ($statuses as $status)
                <div class="column" data-status="{{ $status }}">
                    <h2>{{ Str::headline($status) }}</h2>
                    <ul class="task-list"></ul>
                </div>
            @endforeach
        </section>
    </main>

    <script src="{{ asset('js/board.js') }}"></script>
</body>
</html>