let redirectAfterLogin = null;

export const setRedirectUrl = (url) => {
  redirectAfterLogin = url;
};

export const getRedirectUrl = () => {
  return redirectAfterLogin;
};

export const clearRedirectUrl = () => {
  redirectAfterLogin = null;
};
