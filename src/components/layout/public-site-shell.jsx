import PublicBreadcrumbs from "./public-breadcrumbs";
import PublicFooter from "./public-footer";
import PublicHeader from "./public-header";

export default function PublicSiteShell({ children }) {
  return (
    <>
      <PublicHeader />
      <PublicBreadcrumbs />
      {children}
      <PublicFooter />
    </>
  );
}
