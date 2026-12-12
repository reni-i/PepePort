import { Head } from '@inertiajs/react';
import HeroSection from '@/components/landing/HeroSection';
import NewsSection from '@/components/landing/NewsSection';
import PepeBotSection from '@/components/landing/PepeBotSection';
import ServiceCategoriesSection from '@/components/landing/ServiceCategoriesSection';
import ServiceChannelsSection from '@/components/landing/ServiceChannelsSection';
import UmkmSection from '@/components/landing/UmkmSection';
import VillageInformation from '@/components/landing/VillageInformation';
import type { NewsArticle } from '@/data/berita';
import type { VillageActivity } from '@/data/kegiatan';
import type { HomeProfileProps, PublicUmkmItem } from '@/types';

interface WelcomeProps {
    homeProfile: HomeProfileProps;
    homeUmkms: PublicUmkmItem[];
    homeNews?: NewsArticle[];
    homeActivities?: VillageActivity[];
}

export default function Welcome({
    homeProfile,
    homeUmkms,
    homeNews = [],
    homeActivities = [],
}: WelcomeProps) {
    return (
        <>
            <Head
                title={`${homeProfile.portal_name} — ${homeProfile.portal_tagline}`}
            />
            <HeroSection profile={homeProfile} />
            <ServiceCategoriesSection />
            <ServiceChannelsSection />
            <NewsSection articles={homeNews} activities={homeActivities} />
            <UmkmSection umkms={homeUmkms} />
            <VillageInformation profile={homeProfile} />
            <PepeBotSection />
        </>
    );
}
