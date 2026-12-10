import AttractionsPageContent from "./attractions-page-content";
import { getAttractions } from "@/services/attraction-service";

export const metadata = {
  title: "Explore Nearby | StayEase",
  description: "Discover nearby places, local favorites and ways to explore during your stay at StayEase.",
};

export const dynamic = "force-dynamic";

export default async function AttractionsPage() {
  const data = await getAttractions().catch(() => null);

  return (
    <AttractionsPageContent
      attractions={data?.attractions || []}
      activities={data?.activities || []}
      hotelMapQuery={data?.hotelMapQuery || "StayEasy Hotel"}
      loadError={!data}
    />
  );
}
