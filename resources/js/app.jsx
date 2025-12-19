import React from 'react';
import ReactDOM from 'react-dom/client';
import '../css/app.css';

function App() {
    return <h1>Hello React in Laravel!</h1>;
}

ReactDOM.createRoot(document.getElementById('app')).render(<App />);
