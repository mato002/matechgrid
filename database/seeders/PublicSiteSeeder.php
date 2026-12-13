<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Industry;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductFaq;
use App\Models\ProductFeature;
use App\Models\Service;
use Illuminate\Database\Seeder;

class PublicSiteSeeder extends Seeder
{
    public function run(): void
    {
        $catalogue = [
            'Property Management' => [
                ['Property Management System', 'A configurable platform concept for managing properties, tenants, leases, maintenance and operational records.'],
            ],
            'Utilities' => [['UtilityFlow — Water and Electricity Management', 'A configurable solution concept for utility readings, billing, payments and service records.']],
            'Finance' => [['Loan and Microfinance Management System', 'A configurable workflow for loan applications, repayment schedules, client records and portfolio reporting.']],
            'Telecommunications' => [['ISP and Hotspot Billing System', 'A configurable platform for subscriber records, plans, usage, billing and service workflows.']],
            'Retail and Operations' => [
                ['Inventory Management System', 'A flexible way to track stock, suppliers, movements and inventory reporting.'],
                ['POS and Retail Management System', 'A configurable retail workflow for sales, products, stock and day-to-day store operations.'],
            ],
            'Business Systems' => [['ERP Solutions', 'Business process modules that can be scoped and configured around your organization.']],
            'Digital Commerce' => [['E-commerce and Marketplace Solutions', 'Digital storefronts and marketplace experiences tailored to your products and operating model.']],
            'Education' => [['School Management System', 'A configurable platform concept for school administration, communication, records and operational workflows.']],
            'Logistics' => [['Courier and Logistics Management System', 'A configurable workflow for consignments, dispatch, tracking and delivery operations.']],
        ];
        $featuredProducts = [
            'property-management-system',
            'utilityflow-water-and-electricity-management',
            'isp-and-hotspot-billing-system',
        ];
        $productFeatures = [
            'property-management-system' => ['Tenant and lease records', 'Maintenance request tracking', 'Property portfolio reporting'],
            'utilityflow-water-and-electricity-management' => ['Meter reading workflows', 'Utility billing and payments', 'Service account history'],
            'loan-and-microfinance-management-system' => ['Loan application records', 'Repayment schedule tracking', 'Portfolio reporting'],
            'isp-and-hotspot-billing-system' => ['Subscriber and plan management', 'Usage and billing records', 'Service operations'],
            'inventory-management-system' => ['Stock and supplier records', 'Inventory movement tracking', 'Stock level reporting'],
            'pos-and-retail-management-system' => ['Sales and checkout workflows', 'Product and stock management', 'Daily sales reporting'],
            'erp-solutions' => ['Business operations modules', 'Connected team workflows', 'Management reporting'],
            'e-commerce-and-marketplace-solutions' => ['Product catalogue management', 'Online order workflows', 'Storefront operations'],
            'school-management-system' => ['Student and staff records', 'Attendance and communication', 'School administration'],
            'courier-and-logistics-management-system' => ['Consignment and dispatch records', 'Delivery tracking and status', 'Logistics operations'],
        ];
        foreach ($catalogue as $categoryName => $products) {
            $category = ProductCategory::updateOrCreate(['slug' => str($categoryName)->slug()], ['name' => $categoryName]);
            foreach ($products as [$name,$description]) {
                $product = Product::updateOrCreate(['slug' => str($name)->slug()], [
                    'product_category_id' => $category->id, 'name' => $name, 'short_description' => $description,
                    'description' => $description.' Final functionality, deployment approach and integration scope are defined together with each customer.',
                    'availability' => 'Customizable', 'target_customers' => 'Businesses in this product category seeking configurable operational software.', 'deployment_options' => 'Deployment options are agreed during requirements discovery. Separate hosting and private deployment can be discussed.',
                    'featured' => in_array(str($name)->slug()->toString(), $featuredProducts, true), 'published' => true,
                ]);
                foreach ($productFeatures[$product->slug] ?? [] as $order => $feature) {
                    ProductFeature::updateOrCreate(['product_id' => $product->id, 'feature' => $feature], ['sort_order' => $order]);
                }
                ProductFaq::updateOrCreate(['product_id' => $product->id, 'question' => 'Can this product be customized?'], ['answer' => 'Customization is scoped after discussing your requirements, existing workflows and preferred deployment approach.', 'sort_order' => 0]);
                ProductFaq::updateOrCreate(['product_id' => $product->id, 'question' => 'How do we request a demonstration or quote?'], ['answer' => 'Use the request form on this page and our team will follow up to clarify your needs.', 'sort_order' => 1]);
            }
        }
        $services = [
            'Custom Software Development' => 'Software designed around your business requirements and workflows.',
            'Website Development' => 'Accessible, responsive websites that clearly present your business and services.',
            'Web Application Development' => 'Secure web applications for managing operations, information and customer experiences.',
            'Mobile Application Development' => 'Mobile experiences shaped around the people who use your services.',
            'Business Automation' => 'Practical automation that reduces repetitive work and connects your processes.',
            'Database Design and Management' => 'Reliable data structures, integrations and ongoing database support.',
            'API Development and Integration' => 'Well-considered integrations that help your systems work together.',
            'Payment Gateway Integration' => 'Payment workflows integrated to suit your platform and business needs.',
            'SMS and Notification Integration' => 'Customer and team notifications connected to your application workflows.',
            'ISP and Network Solutions' => 'Software and technical support for internet service providers and network operations.',
            'UI/UX Design' => 'Clear, usable interfaces developed around your customers and team.',
            'Software Maintenance and Support' => 'Ongoing improvements, maintenance and technical support for your software.',
            'Technology Consulting' => 'Practical guidance to help you choose and plan technology with confidence.',
        ];
        foreach ($services as $title => $description) {
            Service::updateOrCreate(['slug' => str($title)->slug()], ['title' => $title, 'description' => $description, 'details' => $description, 'published' => true]);
        }
        $faqs = [
            ['Can you customize a product for our business?', 'Yes. We can discuss your workflows, identify what needs to change, and define a suitable customization scope.'],
            ['How do we get a quote?', 'Send us a short description of your project, desired timeline and any requirements you already know. We will follow up to clarify the scope.'],
            ['Do you provide ongoing support?', 'Support and maintenance options can be agreed as part of your project or product deployment.'],
            ['Can you integrate with our existing systems?', 'We can assess available systems and integration options during requirements discovery.'],
        ];
        foreach ($faqs as $index => [$question,$answer]) {
            Faq::updateOrCreate(['question' => $question], ['answer' => $answer, 'sort_order' => $index, 'published' => true]);
        }
        $industries = [
            'Property and Real Estate' => ['Managing leases, maintenance requests, tenant communication and property records across sites.', 'Property management workflows, tenant portals and utility management.'],
            'Financial Services' => ['Tracking client applications, repayments, records and portfolio workflows consistently.', 'Loan and microfinance management with configurable approval and reporting flows.'],
            'Retail and Wholesale' => ['Coordinating stock levels, sales, suppliers and reporting across locations.', 'Inventory, point of sale and e-commerce systems configured to operations.'],
            'Education' => ['Keeping administration, records and communication organized across school teams.', 'School management tools and tailored portals for school workflows.'],
            'Logistics and Transportation' => ['Maintaining visibility across consignments, dispatch, delivery and customer updates.', 'Courier and logistics workflows with tracking and notification integrations.'],
            'Telecommunications and ISPs' => ['Managing subscriber accounts, service plans, billing and network operations.', 'ISP and hotspot billing systems and network service integrations.'],
            'Utilities and Property Services' => ['Recording meter readings, billing cycles, service requests and account histories.', 'UtilityFlow style water and electricity management workflows.'],
            'General Business' => ['Reducing manual handoffs between teams and gaining a consistent view of business operations.', 'Custom web applications, automation, integrations and business software.'],
        ];
        foreach ($industries as $name => [$challenges,$solutions]) {
            Industry::updateOrCreate(['slug' => str($name)->slug()], ['name' => $name, 'description' => 'We work with organizations in this sector to understand their workflows and identify practical technology options.', 'challenges' => $challenges, 'solutions' => $solutions, 'published' => true]);
        }
    }
}
