# 📘 Review: Grades and Eligibility Services

**Reviewer:** Hamza  
**Folder:** `classes/RosarioSIS/Core/`

---

## 📋 Summary

| # | Service | Main work |
|:-:|---------|-----------|
| 1 | `GradebookPointsCalculator` | Makes grade from assignment points |
| 2 | `EligibilityEvaluator` | Checks student eligibility |
| 3 | `FinalGradeCalculator` | Makes semester and full year grade |
| 4 | `CreditPolicy` | Decides student credit |

---

## 1. GradebookPointsCalculator

This file collects points of assignments and makes one grade from them. It has two ways, one for final grade and one for eligibility.

- ✅ **Good thing:** Now the code is in one place, not two places.
- ❓ **My point:** `forEligibility` takes `$weightCategories` but it does not use it.

---

## 2. EligibilityEvaluator

This file checks the student result. The result can be **Passing**, **Borderline**, **Failing** or **Incomplete**.

- ✅ **Good thing:** It is short and easy to understand.
- ❓ **My question:** Why borderline is fixed at half of GP scale? Can school change it?

---

## 3. FinalGradeCalculator

This file makes the grade for semester or full year. Every marking period has its own weight.

- ✅ **Good thing:** N/A grade is not counted as zero.
- ❓ **My point:** If the graded periods have no weight, the answer is 0, not N/A. I think this can confuse people.

---

## 4. CreditPolicy

This file decides how much credit the student gets. Student gets credit when weighted GP is not zero and is passing or more. It also changes GP in some full year cases.

- ✅ **Good thing:** It does not use database, so testing is easy.
- ❓ **My question:** In this GP change, if percent is N/A, GP can become 0. Is it correct?
