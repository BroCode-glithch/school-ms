import React, { useEffect, useState } from 'react';

export default function ClassResult({ classId, termId = null }) {
  const [loading, setLoading] = useState(true);
  const [result, setResult] = useState(null);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (!classId) return;
    setLoading(true);

    let url = `/api/results/auto/class/${classId}`;
    if (termId) {
      url += `?term=${termId}`;
    }

    fetch(url)
      .then((r) => r.json())
      .then((data) => {
        setResult(data);
        setLoading(false);
      })
      .catch((e) => {
        setError(e.message);
        setLoading(false);
      });
  }, [classId, termId]);

  if (loading) return <div>Loading class results…</div>;
  if (error) return <div>Error: {error}</div>;
  if (!result) return <div>No result</div>;

  return (
    <div className="result-class">
      <h2>Class {result.class_id} — Term: {result.term}</h2>
      <div>
        {result.results.map((r) => (
          <div key={r.student_id} style={{ marginBottom: 20 }}>
            <h4>Student #{r.student_id}</h4>
            <div>Average: {r.average_percentage}% — Grade: {r.grade}</div>
            <table border="1" cellPadding="6">
              <thead>
                <tr>
                  <th>Subject</th>
                  <th>Total</th>
                  <th>Percentage</th>
                  <th>Grade</th>
                </tr>
              </thead>
              <tbody>
                {r.subjects.map((s) => (
                  <tr key={s.subject_id}>
                    <td>{s.subject_name}</td>
                    <td>{s.total}</td>
                    <td>{s.percentage}</td>
                    <td>{s.grade}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ))}
      </div>
    </div>
  );
}
