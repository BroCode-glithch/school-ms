import React from 'react';
import ReactDOM from 'react-dom/client';
import '../css/app.css';
import StudentResult from './pages/results/StudentResult';
import ClassResult from './pages/results/ClassResult';

function App() {
    // Simple hash-based routing: #/results/student/:id or #/results/class/:id?term=ID
    const hash = (window.location.hash || '').replace(/^#/, '');

    if (hash.startsWith('/results/student/')) {
        const id = hash.split('/')[3];
        return <StudentResult studentId={id} />;
    }

    if (hash.startsWith('/results/class/')) {
        const parts = hash.split('/');
        const id = parts[3];
        // parse query-like '?term=1'
        const q = window.location.hash.split('?')[1] || '';
        const termParam = new URLSearchParams(q).get('term');
        return <ClassResult classId={id} termId={termParam} />;
    }

    return (
        <div>
            <h1>Hello React in Laravel!</h1>
            <p>
                Use the links below to view the new results pages (client-side):
            </p>
            <ul>
                <li><a href="#/results/student/1">Student Result #1</a></li>
                <li><a href="#/results/class/1">Class Result #1</a></li>
            </ul>
        </div>
    );
}

ReactDOM.createRoot(document.getElementById('app')).render(<App />);
