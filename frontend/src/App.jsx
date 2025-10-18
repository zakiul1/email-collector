import { useState, useEffect } from "react";

const API_BASE = "http://127.0.0.1:8000/api";

export default function App() {
  const [query, setQuery] = useState("t-shirt supplier in USA");
  const [count, setCount] = useState(10);
  const [jobId, setJobId] = useState(null);
  const [status, setStatus] = useState(null);
  const [rows, setRows] = useState([]);
  const [total, setTotal] = useState(0);
  const [done, setDone] = useState(0);
  const running = status === "running";

  async function startJob(e) {
    e.preventDefault();
    setJobId(null);
    setStatus(null);
    setRows([]);
    setTotal(0);
    setDone(0);

    const res = await fetch(`${API_BASE}/jobs`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ query, count: Number(count) }),
    });
    const data = await res.json();
    setJobId(data.id);
  }

  async function stopJob() {
    if (!jobId) return;
    await fetch(`${API_BASE}/jobs/${jobId}/cancel`, { method: "PATCH" });
  }

  useEffect(() => {
    if (!jobId) return;
    const t = setInterval(async () => {
      const res = await fetch(`${API_BASE}/jobs/${jobId}`);
      const data = await res.json();

      setStatus(data.job.status);

      // map rows + compute progress
      const sites = data.sites || [];
      const table = sites.map((s) => ({
        url: s.url,
        emails: s.emails,
        error: s.error,
        visited_at: s.visited_at,
      }));
      setRows(table);
      setTotal(sites.length);
      setDone(sites.filter((s) => !!s.visited_at).length);

      if (
        data.job.status === "completed" ||
        data.job.status === "failed" ||
        data.job.status === "cancelled"
      ) {
        clearInterval(t);
      }
    }, 1200);
    return () => clearInterval(t);
  }, [jobId]);

  function exportCSV() {
    if (!rows.length) return;
    const header = "Website,#Emails,Emails\n";
    const lines = rows
      .map((r) => {
        const list = (r.emails || []).join("; ");
        return `"${r.url}",${r.emails?.length || 0},"${list}"`;
      })
      .join("\n");
    const blob = new Blob([header + lines], {
      type: "text/csv;charset=utf-8;",
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `emails_${jobId || "results"}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  }

  const pct = total ? Math.round((done / total) * 100) : 0;

  return (
    <div className="mx-auto max-w-5xl p-6 font-sans">
      <h1 className="text-2xl font-semibold">
        Email Collector (Laravel + MySQL + React)
      </h1>

      <form onSubmit={startJob} className="mt-4 flex gap-3">
        <input
          value={query}
          onChange={(e) => setQuery(e.target.value)}
          placeholder="e.g., t-shirt supplier in USA"
          className="flex-1 rounded-lg border border-gray-300 px-3 py-2 outline-none focus:border-gray-400"
          disabled={running}
        />
        <input
          type="number"
          min="1"
          max="50"
          value={count}
          onChange={(e) => setCount(e.target.value)}
          className="w-28 rounded-lg border border-gray-300 px-3 py-2 outline-none focus:border-gray-400"
          disabled={running}
        />
        <button
          type="submit"
          className="rounded-lg bg-gray-900 px-4 py-2 text-white hover:bg-black/90 disabled:opacity-50"
          disabled={running}
        >
          Start
        </button>
        {jobId && running && (
          <button
            type="button"
            onClick={stopJob}
            className="rounded-lg border px-4 py-2 disabled:opacity-50"
          >
            Stop
          </button>
        )}
      </form>

      {jobId && (
        <div className="mt-2 text-sm text-gray-700 flex items-center gap-4">
          <span>
            Job ID: {jobId} — Status:{" "}
            <b className="uppercase">{status || "queued"}</b>
          </span>
          {total > 0 && (
            <div className="flex items-center gap-2">
              <div className="h-2 w-48 rounded bg-gray-200">
                <div
                  className="h-2 rounded bg-gray-900 transition-all"
                  style={{ width: `${pct}%` }}
                />
              </div>
              <span className="tabular-nums">
                {done}/{total} ({pct}%)
              </span>
            </div>
          )}
          {running && (
            <span className="ml-2 animate-pulse text-xs text-gray-500">
              Working…
            </span>
          )}
        </div>
      )}

      <div className="mt-6">
        <div className="mb-2 flex items-center justify-between">
          <h3 className="text-lg font-medium">Results</h3>
          <button
            onClick={exportCSV}
            disabled={!rows.length}
            className="rounded-lg border px-3 py-1.5 text-sm disabled:opacity-50"
          >
            Export CSV
          </button>
        </div>

        <div className="overflow-x-auto rounded-lg border">
          <table className="w-full border-collapse text-sm">
            <thead className="bg-gray-50">
              <tr>
                <th className="p-3 text-left">Website</th>
                <th className="p-3 text-right">#</th>
                <th className="p-3 text-left">Emails</th>
                <th className="p-3 text-left">Error</th>
              </tr>
            </thead>
            <tbody>
              {rows.length ? (
                rows.map((r, i) => (
                  <tr key={i} className="border-t align-top">
                    <td className="p-3">
                      <a
                        className="text-blue-600 underline"
                        href={r.url}
                        target="_blank"
                        rel="noreferrer"
                      >
                        {r.url}
                      </a>
                    </td>
                    <td className="p-3 text-right">{r.emails?.length || 0}</td>
                    <td className="p-3">
                      {(r.emails || []).map((e, j) => (
                        <div key={j} className="break-all">
                          {e}
                        </div>
                      ))}
                    </td>
                    <td className="p-3 text-red-600">{r.error || ""}</td>
                  </tr>
                ))
              ) : (
                <tr>
                  <td colSpan="4" className="p-4 text-gray-600">
                    No results yet.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      <p className="mt-4 text-xs text-gray-500">
        Please use responsibly. Respect robots.txt and anti-spam laws
        (CAN-SPAM/GDPR).
      </p>
    </div>
  );
}
