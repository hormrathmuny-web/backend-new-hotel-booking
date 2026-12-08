const apiBase = (process.env.NEXT_PUBLIC_BACKEND_URL || "http://localhost:8000/api").replace(/\/$/, "");

async function request(path, options = {}) {
  const response = await fetch(apiBase + path, {
    ...options,
    headers: { Accept: "application/json", "Content-Type": "application/json", ...options.headers },
    cache: "no-store",
  });
  const body = await response.json().catch(() => ({}));

  if (!response.ok) {
    const error = new Error(body.message || "The hotel service could not complete the request.");
    error.details = body.errors || {};
    throw error;
  }

  return body.data;
}

export function getRooms({ checkIn, checkOut } = {}) {
  const query = new URLSearchParams();
  if (checkIn) query.set("checkIn", checkIn);
  if (checkOut) query.set("checkOut", checkOut);
  return request("/room-types" + (query.size ? "?" + query.toString() : ""));
}

export function getRoomById(id) {
  return request("/room-types/" + encodeURIComponent(id));
}

export function createBooking(booking) {
  return request("/bookings", { method: "POST", body: JSON.stringify(booking) });
}
