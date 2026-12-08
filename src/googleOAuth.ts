/** Starts the backend-driven Google sign-in flow. */
export const startGoogleOAuth = (): void => {
  window.location.assign(`${import.meta.env.BASE_URL}api/auth/google/`)
}
