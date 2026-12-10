import { apiRequest } from "@/lib/api";

export function login(credentials) {
  return apiRequest("/auth/login", {
    method: "POST",
    body: JSON.stringify(credentials),
    token: null,
  });
}

export function registerAccount(account) {
  return apiRequest("/auth/register", {
    method: "POST",
    body: JSON.stringify(account),
    token: null,
  });
}

export function getCurrentUser() {
  return apiRequest("/auth/me");
}

export function logout() {
  return apiRequest("/auth/logout", { method: "POST" });
}

export function getMyBookings() {
  return apiRequest("/account/bookings");
}

export function updateProfile(profile) {
  return apiRequest("/account/profile", {
    method: "PUT",
    body: JSON.stringify(profile),
  });
}
