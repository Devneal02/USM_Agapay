const fs = require('fs');
const path = require('path');

const srcDir = path.join(__dirname, 'usm-agapay-frontend', 'src');
const localesDir = path.join(srcDir, 'locales');
const files = ['en.json', 'ceb.json', 'tl.json'];

const additions = {
    "dashboard": {
        "executive": {
            "title": "University Dashboard",
            "subtitle": "University-wide overview of ticket status, ARTA compliance, and performance metrics.",
            "kicker": "Administration",
            "stats": {
                "total": { "label": "Total Tickets", "caption": "University-wide" },
                "open": { "label": "Open Tickets", "caption": "Active queue" },
                "compliance": { "label": "Compliance", "caption": "ARTA compliance rate" },
                "evaluations": { "label": "Evaluations", "caption": "Resolved-ticket feedback" }
            },
            "performance": {
                "kicker": "Performance",
                "title": "Office Performance",
                "resolved": "Resolved",
                "empty": "No office report data yet."
            },
            "metrics": {
                "notAvailable": "N/A"
            },
            "adminLinks": {
                "users": "Users",
                "offices": "Offices",
                "services": "Services",
                "arta": "ARTA Compliance"
            },
            "quickLinks": {
                "kicker": "Management",
                "title": "Quick Links"
            }
        },
        "staff": {
            "welcome": "Welcome back",
            "fallbackName": "there",
            "kicker": "Staff Dashboard",
            "subtitle": "Your active queue, recent tickets, and pending tasks.",
            "stats": {
                "waiting": { "label": "Waiting", "caption": "Ready to claim" },
                "open": { "label": "In Progress", "caption": "Actively processing" },
                "resolved": { "label": "Resolved", "caption": "Closed recently" },
                "arta": { "label": "ARTA Risk", "caption": "Warnings and breaches" }
            },
            "queue": {
                "kicker": "Office queue",
                "title": "Ticket Queue",
                "subtitle": "Unclaimed tickets awaiting your office.",
                "viewFull": "View full queue",
                "viewTicket": "View ticket",
                "empty": "Queue is empty",
                "emptyDesc": "No new tickets to claim right now.",
                "clientFallback": "Unknown Client",
                "officeFallback": "Unknown Office"
            },
            "claimed": {
                "kicker": "My tasks",
                "title": "My Tickets",
                "viewAll": "View all",
                "empty": "You have no claimed tickets."
            },
            "notifications": {
                "kicker": "Updates",
                "title": "Notifications"
            },
            "artaAlert": {
                "kicker": "ARTA Warning",
                "message": "You have tickets approaching their ARTA deadlines.",
                "viewQueue": "View Queue"
            }
        }
    },
    "profile": {
        "page": {
            "kicker": "Account",
            "title": "Profile Settings",
            "subtitle": "Manage your personal information and preferences."
        },
        "clientIdNotSpecified": "Client ID not specified",
        "changePhoto": "Change photo",
        "avatar": {
            "uploading": "Uploading...",
            "updated": "Avatar updated"
        },
        "personal": {
            "kicker": "Personal Information",
            "title": "Contact Details"
        },
        "fields": {
            "fullName": "Full Name",
            "email": "Email Address",
            "phone": "Phone Number",
            "collegeProgram": "College / Program"
        },
        "actions": {
            "save": "Save changes",
            "saving": "Saving...",
            "saved": "Saved"
        }
    },
    "help": {
        "kicker": "Support",
        "title": "Help & Support",
        "subtitle": "Find answers to common questions or reach out to our team.",
        "needDirectHelp": "Need Direct Help?",
        "supportDescription": "Can't find what you're looking for? Our support team is here.",
        "contactLabel": "Contact Us",
        "emailSupport": "Email Support",
        "faqLabel": "FAQ",
        "faqTitle": "Frequently Asked Questions",
        "supportTeam": "Support Team"
    },
    "notFound": {
        "message": "The page you are looking for does not exist or has been moved.",
        "backHome": "Back to Home"
    },
    "ticket": {
        "detail": {
            "evaluation": {
                "starsAria": "Rating: {stars} out of 5 stars"
            }
        }
    },
    "evaluationBuilder": {
        "previewLikert": {
            "0": "Strongly Disagree",
            "1": "Disagree",
            "2": "Neutral",
            "3": "Agree",
            "4": "Strongly Agree"
        }
    },
    "evaluationForm": {
        "likert": {
            "0": "Strongly Disagree",
            "1": "Disagree",
            "2": "Neutral",
            "3": "Agree",
            "4": "Strongly Agree"
        }
    },
    "notifications": {
        "summary": {
            "actionOnly": "{action}",
            "withStatus": "{action} to {status}",
            "withTicket": "{action} on {ticket}"
        }
    }
};

function mergeDeep(target, source) {
    if (typeof target !== 'object' || target === null) {
        return source;
    }
    for (const key in source) {
        if (typeof source[key] === 'object' && source[key] !== null && !Array.isArray(source[key])) {
            if (!target[key]) target[key] = {};
            target[key] = mergeDeep(target[key], source[key]);
        } else {
            if (target[key] === undefined) {
                target[key] = source[key];
            }
        }
    }
    return target;
}

files.forEach(file => {
    const filePath = path.join(localesDir, file);
    if (fs.existsSync(filePath)) {
        let data = JSON.parse(fs.readFileSync(filePath, 'utf8'));
        
        // Fix string/array collisions
        if (data.evaluationBuilder && Array.isArray(data.evaluationBuilder.previewLikert)) {
            data.evaluationBuilder.previewLikert = { ...data.evaluationBuilder.previewLikert };
        }
        if (data.evaluationForm && Array.isArray(data.evaluationForm.likert)) {
            data.evaluationForm.likert = { ...data.evaluationForm.likert };
        }

        data = mergeDeep(data, additions);
        
        // Add root level single strings
        const missingRoot = {
            "a": "A",
            "action": "Action",
            "cancel": "Cancel",
            "close": "Close",
            "confirm": "Confirm",
            "error": "Error",
            "file-removed": "File removed",
            "files-dropped": "Files dropped",
            "info": "Info",
            "load": "Load",
            "saved": "Saved",
            "submit-attachment": "Submit Attachment",
            "submit-comment": "Submit Comment",
            "success": "Success",
            "transferred": "Transferred",
            "warning": "Warning"
        };
        for (let k in missingRoot) {
            if (data[k] === undefined) {
                data[k] = missingRoot[k];
            }
        }

        fs.writeFileSync(filePath, JSON.stringify(data, null, 4));
        console.log('Updated ' + file);
    }
});
