import React, { useEffect, useState } from 'react';

export default function StudentResult({ studentId }) {
  const [loading, setLoading] = useState(true);
  const [result, setResult] = useState(null);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (!studentId) return;
    setLoading(true);
    fetch(`/api/results/auto/student/${studentId}`)
      .then((r) => r.json())
      .then((data) => {
        setResult(data);
        setLoading(false);
      })
      .catch((e) => {
        setError(e.message);
        setLoading(false);
      });
  }, [studentId]);

  if (loading) return <div>Loading student result…</div>;
  if (error) return <div>Error: {error}</div>;
  if (!result) return <div>No result found</div>;

  return (
    <div className="result-student">
      <h2>Student Result — #{result.student_id}</h2>
      <div>Term: {result.term}</div>

      <table className="table-auto mt-4" border="1" cellPadding="6">
        <thead>
          <tr>
            <th>Subject</th>
            <th>Components</th>
            <th>Total</th>
            <th>Percentage</th>
            <th>Grade</th>
            <th>Remark</th>
          </tr>
        </thead>
        <tbody>
          {result.subjects.map((s) => (
            <tr key={s.subject_id}>
              <td>{s.subject_name}</td>
              <td>
                {Object.entries(s.components).map(([k, v]) => (
                  <div key={k}>{k}: {v.raw}/{v.max}</div>
                ))}
              </td>
              <td>{s.total}</td>
              <td>{s.percentage}%</td>
              <td>{s.grade}</td>
              <td>{s.remark}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
